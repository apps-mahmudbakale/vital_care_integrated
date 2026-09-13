# Design Document: Nursing Tasks Modal

## Overview

The Nursing Tasks Modal is a feature that enables nurses to create multiple nursing tasks in bulk from the admission show view. It integrates seamlessly with the existing global modal system and the current inline task creation interface. The modal provides an efficient workflow for managing complex patient care scenarios where multiple tasks need to be created simultaneously.

### Key Design Goals

1. **Consistency**: Follow existing global modal patterns used throughout the EMR application
2. **Efficiency**: Enable bulk task creation without closing and reopening the modal
3. **Usability**: Provide clear feedback and intuitive dynamic row management
4. **Reliability**: Ensure atomic transaction handling and data consistency
5. **Accessibility**: Maintain semantic HTML and ARIA compliance
6. **Integration**: Coexist seamlessly with the existing inline task creation interface

---

## Architecture

### High-Level Component Structure

```
Admission Show View
├── Nursing Tasks Tab
│   ├── Inline Task Creation (existing)
│   ├── "Add Bulk Tasks" Button (new)
│   └── Tasks List Display
│
└── Global Modal System
    └── Nursing Tasks Modal Form (new)
        ├── Livewire Component: NursingTasksModal
        ├── Blade View: nursing-tasks-modal.blade.php
        └── Route Handler: NursingTasksModalController
```

### Data Flow Diagram

```
User clicks "Add Bulk Tasks" button
    ↓
Global Modal AJAX loader fetches form
    ↓
NursingTasksModal Livewire component renders
    ↓
User adds/removes rows dynamically (Alpine.js)
    ↓
User submits form
    ↓
Livewire validates all rows
    ↓
If valid: Create all tasks in atomic transaction
    ↓
Dispatch close-modal event
    ↓
Modal closes
    ↓
NursingTasks component refreshes
    ↓
Success notification displayed
```

### Integration with Global Modal System

The modal leverages the existing global modal pattern:

1. **Trigger Button**: Uses `data-bs-toggle="modal"`, `data-bs-target="#global-modal"`, and `data-url` attributes
2. **AJAX Loading**: The global modal JavaScript automatically loads the form via AJAX
3. **Modal Sizing**: Dynamically set to `modal-lg` for the nursing tasks form
4. **Event Handling**: Uses Livewire's `close-modal` event to close the modal after successful submission
5. **Notification System**: Uses the existing `notify` event for success/error messages

---

## Components and Interfaces

### 1. Livewire Component: NursingTasksModal

**Location**: `app/Livewire/Admissions/NursingTasksModal.php`

**Responsibilities**:
- Manage form state (task rows, validation)
- Handle dynamic row addition/removal
- Validate all rows before submission
- Create tasks in an atomic transaction
- Emit events for modal closure and notifications

**Public Properties**:
```php
public Admission $admission;
public array $tasks = [];  // Array of task rows
public bool $isSubmitting = false;
```

**Key Methods**:
```php
public function mount(Admission $admission)
public function addTask()
public function removeTask($index)
public function submitTasks()
public function validateTasks()
```

**Validation Rules**:
```php
protected function rules()
{
    return [
        'tasks.*.task_description' => 'required|string|max:500',
        'tasks.*.due_at' => 'nullable|date_format:Y-m-d\TH:i',
    ];
}
```

**Events Emitted**:
- `close-modal`: Closes the global modal after successful creation
- `notify`: Displays success/error notifications
- `refreshNursingTasks`: Triggers refresh of the NursingTasks component

### 2. Blade View: nursing-tasks-modal.blade.php

**Location**: `resources/views/livewire/admissions/nursing-tasks-modal.blade.php`

**Structure**:
```
Modal Header
├── Title: "Create Nursing Tasks"
└── Close Button

Modal Body
├── Form with dynamic rows
│   ├── Row 1: Task Description + Due At + Delete Button
│   ├── Row 2: Task Description + Due At + Delete Button
│   └── ... (additional rows)
├── "Add Another Task" Button
└── Validation Error Messages

Modal Footer
├── Cancel Button
└── Create Tasks Button (with loading state)
```

**Key Features**:
- Uses Livewire directives for form binding (`wire:model`, `wire:click`)
- Alpine.js for dynamic row management (if needed for client-side interactivity)
- Bootstrap form styling for consistency
- Inline error messages with `@error` directives
- Loading spinner on submit button

### 3. Route Handler: NursingTasksModalController

**Location**: `app/Http/Controllers/Admissions/NursingTasksModalController.php`

**Endpoint**: `GET /admissions/{admission}/nursing-tasks-modal`

**Responsibility**: Return the modal form view (Livewire component)

**Response**: Blade view containing the Livewire component (not a full page)

---

## Database Schema

### Existing NursingTask Table

The existing `nursing_tasks` table already has the required structure:

```sql
CREATE TABLE nursing_tasks (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    admission_id BIGINT UNSIGNED NOT NULL,
    procedure_order_id BIGINT UNSIGNED NULLABLE,
    task_description TEXT NOT NULL,
    status ENUM('pending', 'completed') DEFAULT 'pending',
    due_at TIMESTAMP NULLABLE,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (admission_id) REFERENCES admissions(id) ON DELETE CASCADE,
    FOREIGN KEY (procedure_order_id) REFERENCES procedure_orders(id) ON DELETE SET NULL
);
```

**No schema changes required** - the existing structure supports all requirements.

### Data Consistency Considerations

- **Timezone Handling**: The `due_at` field uses Laravel's datetime casting, which automatically handles timezone conversion based on the application's configured timezone
- **Atomic Transactions**: All tasks created in a single request are wrapped in a database transaction to ensure atomicity
- **Admission Relationship**: All tasks are linked to the admission via `admission_id` foreign key

---

## API/Route Design

### Route Definition

```php
// routes/web.php
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/admissions/{admission}/nursing-tasks-modal', 
        [NursingTasksModalController::class, 'show'])
        ->name('app.admissions.nursing-tasks-modal');
});
```

### Controller Method

```php
public function show(Admission $admission)
{
    // Return the Livewire component view (not a full page)
    return view('livewire.admissions.nursing-tasks-modal', [
        'admission' => $admission,
    ]);
}
```

### Livewire Form Submission

The form submission is handled entirely by Livewire:

```php
// In NursingTasksModal component
public function submitTasks()
{
    // Validate all rows
    $this->validate();
    
    // Create tasks in atomic transaction
    DB::transaction(function () {
        foreach ($this->tasks as $taskData) {
            NursingTask::create([
                'admission_id' => $this->admission->id,
                'task_description' => $taskData['task_description'],
                'due_at' => $taskData['due_at'] ?? null,
                'status' => 'pending',
            ]);
        }
    });
    
    // Emit events
    $this->dispatch('notify', [
        'type' => 'success',
        'message' => count($this->tasks) . ' nursing tasks created successfully.'
    ]);
    $this->dispatch('close-modal');
    $this->dispatch('refreshNursingTasks');
}
```

---

## Frontend Form Structure

### Dynamic Row Management

Each task row contains:

1. **Task Description Field**
   - Type: Text input
   - Placeholder: "e.g., Administer Paracetamol 500mg"
   - Required: Yes
   - Max length: 500 characters
   - Validation: Non-empty string

2. **Due At Field**
   - Type: Datetime-local input
   - Required: No
   - Format: `YYYY-MM-DDTHH:mm`
   - Validation: Valid datetime format (optional)

3. **Delete Button**
   - Icon: Trash icon (`ti tabler-trash`)
   - Disabled: When only 1 row remains
   - Action: Removes the row from the form

### Row Addition

- **"Add Another Task" Button**
  - Appends a new empty row to the form
  - Does not submit the form
  - Maintains existing row data
  - Uses Livewire's `wire:click="addTask"` directive

### Form Layout

```html
<form wire:submit.prevent="submitTasks">
    <!-- Dynamic rows container -->
    @foreach($tasks as $index => $task)
        <div class="row g-3 mb-3 align-items-end">
            <!-- Task Description Column -->
            <div class="col-md-7">
                <label class="form-label">Task Description <span class="text-danger">*</span></label>
                <input type="text" 
                       wire:model="tasks.{{ $index }}.task_description"
                       class="form-control @error("tasks.$index.task_description") is-invalid @enderror"
                       placeholder="e.g., Administer Paracetamol 500mg"
                       maxlength="500">
                @error("tasks.$index.task_description")
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            
            <!-- Due At Column -->
            <div class="col-md-4">
                <label class="form-label">Due At (Optional)</label>
                <input type="datetime-local"
                       wire:model="tasks.{{ $index }}.due_at"
                       class="form-control @error("tasks.$index.due_at") is-invalid @enderror">
                @error("tasks.$index.due_at")
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            
            <!-- Delete Button Column -->
            <div class="col-md-1">
                @if(count($tasks) > 1)
                    <button type="button" 
                            class="btn btn-danger btn-icon"
                            wire:click="removeTask({{ $index }})">
                        <i class="ti tabler-trash"></i>
                    </button>
                @endif
            </div>
        </div>
    @endforeach
    
    <!-- Add Another Task Button -->
    <div class="mb-3">
        <button type="button" 
                class="btn btn-label-primary btn-sm"
                wire:click="addTask">
            <i class="ti tabler-plus me-1"></i> Add Another Task
        </button>
    </div>
</form>
```

---

## Validation Logic

### Client-Side Validation

Livewire provides real-time validation feedback:

1. **Required Field Validation**
   - Task description cannot be empty
   - Error message: "The task description field is required."

2. **Datetime Format Validation**
   - Due at must be in valid datetime format
   - Error message: "The due at field must be a valid date."

3. **Field Length Validation**
   - Task description max 500 characters
   - Error message: "The task description may not be greater than 500 characters."

### Server-Side Validation

All validation is performed on the server before task creation:

```php
protected function rules()
{
    return [
        'tasks' => 'required|array|min:1',
        'tasks.*.task_description' => 'required|string|max:500',
        'tasks.*.due_at' => 'nullable|date_format:Y-m-d\TH:i',
    ];
}
```

### Validation Error Handling

- **Inline Errors**: Errors are displayed inline near the affected field
- **Form-Level Errors**: If all rows are empty/invalid, a message indicates at least one valid task is required
- **Error Persistence**: Form data is preserved when validation fails, allowing users to correct errors

### Past-Date Warning

While past-due dates are allowed (as they may be intentional), the UI can display a warning:

```php
// In the view, after the due_at input
@if($task['due_at'] && strtotime($task['due_at']) < time())
    <small class="text-warning">
        <i class="ti tabler-alert-circle me-1"></i> This date is in the past
    </small>
@endif
```

---

## Error Handling and User Feedback

### Error Scenarios

1. **Validation Errors**
   - Displayed inline near affected fields
   - Form is not submitted
   - User can correct and resubmit

2. **Server Errors**
   - Caught and displayed in error notification
   - Modal remains open for user to retry
   - Error message: "Failed to create tasks. Please try again."

3. **Database Transaction Failures**
   - Entire transaction is rolled back
   - No partial task creation
   - User sees error notification

### Success Feedback

1. **Success Notification**
   - Displayed using SweetAlert or toast notification
   - Message: "X nursing tasks created successfully."
   - Auto-dismisses after 3 seconds

2. **Modal Closure**
   - Modal automatically closes after successful creation
   - Smooth transition without jarring UI changes

3. **Component Refresh**
   - NursingTasks component automatically refreshes
   - Newly created tasks appear in the task list immediately

### Loading State

- **Submit Button**: Disabled with loading spinner during submission
- **Prevents Duplicate Submissions**: Button remains disabled until response received
- **Visual Feedback**: Spinner indicates processing is ongoing

---

## Data Flow and State Management

### Form State Management

**Livewire Component State**:
```php
public array $tasks = [
    [
        'task_description' => '',
        'due_at' => null,
    ]
];
public bool $isSubmitting = false;
```

### State Transitions

1. **Initial State**: Form loads with one empty row
2. **User Adds Row**: New empty row appended to `$tasks` array
3. **User Removes Row**: Row removed from `$tasks` array (minimum 1 row maintained)
4. **User Enters Data**: Livewire updates `$tasks` array in real-time
5. **User Submits**: `isSubmitting` set to true, validation runs
6. **Validation Success**: Tasks created in database, events dispatched
7. **Validation Failure**: Errors displayed, form state preserved
8. **Modal Closes**: Component state reset for next use

### Event Flow

```
User Action → Livewire Method → Validation → Database Transaction → Events Dispatched
                                                                      ├── close-modal
                                                                      ├── notify
                                                                      └── refreshNursingTasks
```

### Component Communication

- **Parent Component**: NursingTasks (existing inline form)
- **Modal Component**: NursingTasksModal (new bulk form)
- **Communication**: Via Livewire events (`refreshNursingTasks`)
- **Isolation**: Modal and inline forms operate independently

---

## Data Models

### NursingTask Model

The `NursingTask` model represents a discrete unit of work assigned to nursing staff:

```php
class NursingTask extends Model
{
    protected $fillable = [
        'admission_id',
        'procedure_order_id',
        'task_description',
        'status',
        'due_at',
    ];

    protected $casts = [
        'due_at' => 'datetime',
    ];

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function procedureOrder()
    {
        return $this->belongsTo(ProcedureOrder::class);
    }
}
```

### Task Data Structure

Each task in the modal form follows this structure:

```php
[
    'task_description' => 'string (required, max 500)',
    'due_at' => 'datetime|null (optional)',
]
```

### Database Table Structure

```sql
nursing_tasks (
    id: bigint unsigned primary key,
    admission_id: bigint unsigned (foreign key),
    procedure_order_id: bigint unsigned nullable (foreign key),
    task_description: text,
    status: enum('pending', 'completed'),
    due_at: timestamp nullable,
    created_at: timestamp,
    updated_at: timestamp
)
```

---

## Error Handling

### Error Categories

#### 1. Validation Errors

**Trigger**: User submits form with invalid data

**Handling**:
- Livewire validates all rows before submission
- Errors displayed inline near affected fields
- Form state preserved for correction
- User can correct and resubmit

**Error Messages**:
- "The task description field is required."
- "The due at field must be a valid date."
- "The task description may not be greater than 500 characters."
- "At least one valid task is required."

#### 2. Database Errors

**Trigger**: Database transaction fails during task creation

**Handling**:
- Transaction is rolled back automatically
- No partial task creation occurs
- Error notification displayed to user
- Modal remains open for retry

**Error Messages**:
- "Failed to create tasks. Please try again."
- "A database error occurred. Please contact support."

#### 3. Authorization Errors

**Trigger**: User lacks permission to create tasks for admission

**Handling**:
- Checked before form is displayed
- User redirected with error message
- Prevents unauthorized task creation

**Error Messages**:
- "You do not have permission to create tasks for this admission."

#### 4. Network Errors

**Trigger**: AJAX request fails during modal load or submission

**Handling**:
- Livewire automatically handles network errors
- User sees error notification
- Modal remains open for retry

**Error Messages**:
- "Network error. Please check your connection and try again."

### Error Recovery

1. **Validation Errors**: User corrects data and resubmits
2. **Database Errors**: User retries submission
3. **Network Errors**: User retries submission
4. **Authorization Errors**: User contacts administrator

### Error Logging

- All errors logged to Laravel's error log
- Database transaction failures logged with full context
- Authorization failures logged for security audit

---

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system—essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property 1: Dynamic Row Addition

*For any* form state with N rows, clicking "Add Another Task" SHALL result in a form with N+1 rows, where the new row is empty and all previous rows retain their data.

**Validates: Requirements 5.1**

### Property 2: Dynamic Row Deletion

*For any* form state with N rows where N > 1, clicking the delete button on a row SHALL result in a form with N-1 rows, where all remaining rows retain their data and order.

**Validates: Requirements 5.2**

### Property 3: Minimum Row Constraint

*For any* form state with exactly 1 row, the delete button SHALL be disabled or hidden, preventing the user from removing the last row.

**Validates: Requirements 5.3, 5.4**

### Property 4: Unique Row Identifiers

*For any* form with multiple rows, each row SHALL have a unique index that persists across add/remove operations and correctly identifies the row's position in the array.

**Validates: Requirements 5.5**

### Property 5: Task Description Validation

*For any* task row with an empty or whitespace-only task description, form submission SHALL be rejected with a validation error message displayed inline.

**Validates: Requirements 4.1**

### Property 6: Datetime Format Validation

*For any* task row with an invalid datetime format in the due_at field, form submission SHALL be rejected with a validation error message displayed inline.

**Validates: Requirements 4.2**

### Property 7: Submission Prevention on Invalid Rows

*For any* form state where all rows are empty or invalid, form submission SHALL be prevented and a message SHALL indicate at least one valid task is required.

**Validates: Requirements 4.4**

### Property 8: Error Message Clearing

*For any* task row with a validation error, correcting the field value SHALL cause the error message to disappear.

**Validates: Requirements 4.6**

### Property 9: Form Input Preservation

*For any* form submission that fails validation, all user-entered data in the form SHALL be preserved, allowing the user to correct errors without re-entering all data.

**Validates: Requirements 7.5**

### Property 10: Bulk Task Creation

*For any* valid set of N task rows submitted, exactly N nursing tasks SHALL be created in the database with the correct admission_id, task_description, due_at, and status='pending'.

**Validates: Requirements 3.2, 3.3**

### Property 11: Atomic Transaction

*For any* form submission with multiple task rows, either all tasks are created successfully or none are created (no partial creation).

**Validates: Requirements 9.5**

### Property 12: Task Persistence

*For any* task created via the modal, querying the database immediately after creation SHALL return the task with all submitted data intact.

**Validates: Requirements 9.1**

### Property 13: Null Due At Handling

*For any* task row submitted without a due_at value, the created task in the database SHALL have a NULL due_at field.

**Validates: Requirements 9.4**

### Property 14: Component Refresh After Creation

*For any* successful bulk task creation, the NursingTasks component SHALL refresh and display all newly created tasks in the task list.

**Validates: Requirements 9.2, 10.2**

### Property 15: Validation Consistency

*For any* task data, the validation rules applied in the modal form submission SHALL be identical to the validation rules applied in the inline task creation form.

**Validates: Requirements 10.5**

---

## Testing Strategy

### Unit Tests

**Test File**: `tests/Feature/Livewire/Admissions/NursingTasksModalTest.php`

**Test Cases**:

1. **Modal Form Rendering**
   - Verify modal loads with one empty row
   - Verify form contains all required fields
   - Verify buttons are present and functional

2. **Dynamic Row Management**
   - Test adding rows (Property 1)
   - Test removing rows (Property 2)
   - Test minimum row constraint (Property 3)
   - Test row identifiers (Property 4)

3. **Validation**
   - Test empty task description rejection (Property 5)
   - Test invalid datetime format rejection (Property 6)
   - Test all-empty form rejection (Property 7)
   - Test error message clearing (Property 8)
   - Test input preservation on validation failure (Property 9)

4. **Task Creation**
   - Test single task creation
   - Test multiple task creation (Property 10)
   - Test atomic transaction (Property 11)
   - Test task persistence (Property 12)
   - Test null due_at handling (Property 13)

5. **Component Integration**
   - Test modal closure after successful creation
   - Test success notification display
   - Test component refresh (Property 14)
   - Test validation consistency (Property 15)

### Property-Based Tests

**Test Framework**: Pest with Pest's property testing capabilities or PHPUnit with custom generators

**Property Test Configuration**:
- Minimum 100 iterations per property test
- Each test references its design document property
- Tag format: `Feature: nursing-tasks-modal, Property {number}: {property_text}`

**Example Property Test**:
```php
test('Property 1: Dynamic Row Addition', function () {
    // For any form state with N rows
    $this->actingAs($user)
        ->livewire(NursingTasksModal::class, ['admission' => $admission])
        ->call('addTask')
        ->call('addTask')
        ->assertCount(3, 'tasks');
})->repeat(100);
```

### Integration Tests

**Test Cases**:

1. **Modal AJAX Loading**
   - Verify modal loads via AJAX with correct URL
   - Verify modal size is set to modal-lg

2. **Modal Closure**
   - Verify modal closes after successful creation
   - Verify modal remains open on validation failure

3. **Notification Display**
   - Verify success notification is displayed
   - Verify error notification is displayed on failure

4. **Component Refresh**
   - Verify NursingTasks component refreshes after modal submission
   - Verify newly created tasks appear in the list

### Accessibility Tests

**Manual Testing**:
- Verify form is keyboard navigable
- Verify labels are associated with inputs
- Verify error messages are announced to screen readers
- Verify semantic HTML structure

**Automated Checks**:
- Verify `<label>` elements have `for` attributes
- Verify `aria-describedby` attributes on error messages
- Verify heading hierarchy is correct

### End-to-End Tests

**Scenario 1: Create Single Task**
1. Navigate to admission show view
2. Click "Add Bulk Tasks" button
3. Enter task description
4. Click "Create Tasks"
5. Verify modal closes
6. Verify success notification appears
7. Verify task appears in task list

**Scenario 2: Create Multiple Tasks**
1. Navigate to admission show view
2. Click "Add Bulk Tasks" button
3. Enter first task description
4. Click "Add Another Task"
5. Enter second task description
6. Click "Create Tasks"
7. Verify both tasks appear in task list

**Scenario 3: Validation Error**
1. Navigate to admission show view
2. Click "Add Bulk Tasks" button
3. Leave task description empty
4. Click "Create Tasks"
5. Verify error message appears
6. Verify form data is preserved
7. Enter task description
8. Verify error message disappears
9. Click "Create Tasks"
10. Verify tasks are created

---

## Implementation Considerations

### Performance

- **Bulk Creation**: Creating multiple tasks in a single request is more efficient than multiple individual requests
- **Database Indexing**: Ensure `nursing_tasks.admission_id` is indexed for fast queries
- **Livewire Optimization**: Use `wire:key` on dynamic rows to optimize re-rendering

### Security

- **Authorization**: Verify user has permission to create tasks for the admission
- **Input Sanitization**: Sanitize task descriptions to prevent XSS
- **CSRF Protection**: Livewire automatically handles CSRF token validation
- **Rate Limiting**: Consider rate limiting bulk task creation to prevent abuse

### Browser Compatibility

- **Datetime Input**: Use `datetime-local` input type with fallback for older browsers
- **Alpine.js**: Ensure Alpine.js is loaded for any client-side interactivity
- **Bootstrap**: Ensure Bootstrap 5 is available for modal and form styling

### Timezone Handling

- **Application Timezone**: Configured in `config/app.php`
- **User Timezone**: Consider storing user timezone preference for accurate due_at display
- **Database Storage**: Store all datetimes in UTC, convert on display

---

## Future Enhancements

1. **Task Templates**: Pre-defined task templates for common procedures
2. **Bulk Import**: Import tasks from CSV or other formats
3. **Task Scheduling**: Schedule tasks to be created at specific times
4. **Task Dependencies**: Create tasks with dependencies on other tasks
5. **Recurring Tasks**: Create recurring tasks for ongoing care
6. **Task Assignment**: Assign tasks to specific nurses during creation
7. **Task Priorities**: Set priority levels for tasks during creation

---

## References

- [Livewire Documentation](https://livewire.laravel.com/)
- [Bootstrap Modal Documentation](https://getbootstrap.com/docs/5.0/components/modal/)
- [Laravel Database Transactions](https://laravel.com/docs/database#transactions)
- [ARIA Authoring Practices Guide](https://www.w3.org/WAI/ARIA/apg/)
