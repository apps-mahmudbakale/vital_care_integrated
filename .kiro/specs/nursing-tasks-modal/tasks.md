# Implementation Plan: Nursing Tasks Modal

## Overview

This implementation plan breaks down the Nursing Tasks Modal feature into discrete, actionable coding tasks. The modal enables nurses to create multiple nursing tasks in bulk from the admission show view, integrating seamlessly with the existing global modal system and inline task creation interface.

The implementation follows a layered approach:
1. **Foundation**: Create the Livewire component and route handler
2. **UI Layer**: Build the Blade view with dynamic row management
3. **Validation**: Implement form validation logic
4. **Business Logic**: Implement bulk task creation with atomic transactions
5. **Integration**: Wire components together and handle events
6. **Testing**: Write comprehensive unit, property-based, integration, and accessibility tests

---

## Tasks

- [x] 1. Set up Livewire component foundation and route handler
  - Create `app/Livewire/Admissions/NursingTasksModal.php` with base structure
  - Define public properties: `$admission`, `$tasks`, `$isSubmitting`
  - Implement `mount()` method to initialize form with one empty row
  - Create `app/Http/Controllers/Admissions/NursingTasksModalController.php`
  - Implement `show()` method to return the modal form view
  - Register route: `GET /admissions/{admission}/nursing-tasks-modal`
  - _Requirements: 2.1, 6.1, 6.2_

- [x] 2. Create Blade view for modal form structure
  - Create `resources/views/livewire/admissions/nursing-tasks-modal.blade.php`
  - Implement modal header with title "Create Nursing Tasks"
  - Build dynamic rows container with `@foreach` loop
  - Add form fields: task_description (required), due_at (optional)
  - Implement delete button for each row (disabled when only 1 row)
  - Add "Add Another Task" button with `wire:click="addTask"`
  - Add "Create Tasks" submit button with loading state
  - Add "Cancel" button to close modal
  - Include inline error messages with `@error` directives
  - _Requirements: 2.2, 2.3, 2.4, 2.5, 2.6, 2.7, 8.2, 8.3_

- [x] 3. Implement dynamic row management in Livewire component
  - [x] 3.1 Implement `addTask()` method
    - Append new empty row to `$tasks` array
    - Ensure new row has structure: `['task_description' => '', 'due_at' => null]`
    - Maintain existing row data when adding new rows
    - _Requirements: 5.1_
  
  - [x] 3.2 Implement `removeTask($index)` method
    - Remove row at specified index from `$tasks` array
    - Prevent removal if only 1 row remains
    - Display warning message if attempting to delete last row
    - _Requirements: 5.2, 5.3, 5.4_
  
  - [x] 3.3 Implement row identifier tracking
    - Ensure each row maintains unique index throughout add/remove operations
    - Use array keys to track row positions
    - Verify row identifiers persist across Livewire updates
    - _Requirements: 5.5_

- [x] 4. Implement form validation logic
  - [x] 4.1 Define validation rules in Livewire component
    - Create `rules()` method returning validation rules
    - Task description: required, string, max 500 characters
    - Due at: nullable, datetime format `Y-m-d\TH:i`
    - Ensure at least one task row is required
    - _Requirements: 4.1, 4.2, 4.4_
  
  - [x] 4.2 Implement inline error message display
    - Display error messages near affected fields using `@error` directives
    - Show validation errors for each row independently
    - Clear error messages when user corrects field value
    - _Requirements: 4.5, 4.6_
  
  - [x] 4.3 Implement form input preservation on validation failure
    - Ensure all user-entered data is preserved when validation fails
    - Allow user to correct errors without re-entering all data
    - Maintain row order and data integrity
    - _Requirements: 7.5_

- [x] 5. Implement bulk task creation with atomic transactions
  - [x] 5.1 Implement `submitTasks()` method
    - Validate all rows before submission
    - Set `$isSubmitting = true` to disable submit button
    - Create all tasks in a single database transaction
    - Use `DB::transaction()` to ensure atomicity
    - _Requirements: 3.1, 3.2, 9.5_
  
  - [x] 5.2 Implement task creation logic
    - For each valid task row, create NursingTask record
    - Set admission_id from current admission
    - Set task_description from form row
    - Set due_at from form row (or NULL if not provided)
    - Set status to 'pending'
    - _Requirements: 3.3, 9.1, 9.4_
  
  - [x] 5.3 Implement transaction rollback on failure
    - Catch database exceptions during task creation
    - Ensure no partial task creation occurs
    - Display error notification to user
    - Keep modal open for retry
    - _Requirements: 9.5_

- [x] 6. Implement event handling and notifications
  - [x] 6.1 Implement success notification
    - After successful task creation, dispatch `notify` event
    - Include message: "X nursing tasks created successfully."
    - Use existing notification system (SweetAlert or toast)
    - _Requirements: 7.2, 3.6_
  
  - [x] 6.2 Implement modal closure event
    - After successful creation, dispatch `close-modal` event
    - Modal closes automatically without user action
    - _Requirements: 3.4, 6.6_
  
  - [x] 6.3 Implement component refresh event
    - After successful creation, dispatch `refreshNursingTasks` event
    - Trigger NursingTasks component to refresh
    - Display newly created tasks in task list immediately
    - _Requirements: 3.5, 10.2_
  
  - [x] 6.4 Implement error notification
    - On validation or database errors, dispatch `notify` event with error type
    - Display descriptive error message to user
    - Keep modal open for retry
    - _Requirements: 7.3_
  
  - [x] 6.5 Implement loading state management
    - Disable submit button during submission
    - Show loading spinner on submit button
    - Prevent duplicate submissions
    - Re-enable button on completion (success or error)
    - _Requirements: 7.1_

- [x] 7. Integrate modal with global modal system
  - [x] 7.1 Add "Add Bulk Tasks" button to NursingTasks component
    - Update `resources/views/livewire/admissions/nursing-tasks.blade.php`
    - Add button in card header alongside existing "Add Task" button
    - Use Bootstrap primary button style (`btn btn-primary`)
    - Include icon: `ti tabler-plus` or `ti tabler-list-check`
    - Set data attributes: `data-bs-toggle="modal"`, `data-bs-target="#global-modal"`, `data-url="/admissions/{id}/nursing-tasks-modal"`
    - _Requirements: 1.1, 1.2, 1.3, 1.4, 1.5_
  
  - [x] 7.2 Verify global modal integration
    - Ensure modal loads via AJAX using existing global modal system
    - Verify modal size is set to `modal-lg` for nursing tasks form
    - Test modal closure after successful submission
    - Test modal remains open on validation failure
    - _Requirements: 6.1, 6.2, 6.3, 6.4, 6.5_
  
  - [x] 7.3 Verify coexistence with inline task creation
    - Ensure "Add Task" button and "Add Bulk Tasks" button work independently
    - Verify inline form and modal form don't conflict
    - Test that tasks created via modal appear in task list
    - Test that tasks created via inline form don't affect modal
    - _Requirements: 10.1, 10.3, 10.4_

- [x] 8. Implement accessibility and responsive design
  - [x] 8.1 Implement semantic HTML structure
    - Use `<form>` element for form container
    - Use `<label>` elements with `for` attributes for all inputs
    - Use `<fieldset>` and `<legend>` for logical grouping if needed
    - Use appropriate heading levels (h5 or h6 for modal title)
    - _Requirements: 8.3, 8.4_
  
  - [x] 8.2 Implement ARIA attributes for accessibility
    - Add `aria-describedby` attributes to inputs with error messages
    - Associate error messages with their fields
    - Ensure form is keyboard navigable
    - Verify focus states are visible
    - _Requirements: 8.7_
  
  - [x] 8.3 Implement responsive design
    - Ensure form is usable on mobile, tablet, and desktop
    - Use Bootstrap grid system for responsive layout
    - Test form rows are clearly separated on smaller screens
    - Verify buttons are accessible on touch devices
    - _Requirements: 8.1, 8.6_

- [x] 9. Checkpoint - Verify component structure and basic functionality
  - Ensure all component files are created and properly structured
  - Verify Livewire component mounts correctly with one empty row
  - Verify modal loads via AJAX with correct URL
  - Verify form renders with all required fields
  - Verify "Add Another Task" button adds rows
  - Verify delete button removes rows (except last row)
  - Ask the user if questions arise.

- [x] 10. Write unit tests for form rendering and row management
  - [x] 10.1 Write test for modal form rendering
    - Test modal loads with one empty row
    - Test form contains task_description and due_at fields
    - Test "Add Another Task" button is present
    - Test "Create Tasks" and "Cancel" buttons are present
    - _Requirements: 2.1, 2.4_
  
  - [x] 10.2 Write test for dynamic row addition (Property 1)
    - **Property 1: Dynamic Row Addition**
    - **Validates: Requirements 5.1**
    - Test adding rows increases task count
    - Test new row is empty
    - Test existing rows retain data
    - Run test 100+ iterations with various row counts
  
  - [x] 10.3 Write test for dynamic row deletion (Property 2)
    - **Property 2: Dynamic Row Deletion**
    - **Validates: Requirements 5.2**
    - Test removing rows decreases task count
    - Test remaining rows retain data and order
    - Test row identifiers are correct after deletion
    - Run test 100+ iterations with various row counts
  
  - [x] 10.4 Write test for minimum row constraint (Property 3)
    - **Property 3: Minimum Row Constraint**
    - **Validates: Requirements 5.3, 5.4**
    - Test delete button is disabled when only 1 row exists
    - Test warning message appears when attempting to delete last row
    - Test form always has at least 1 row
    - Run test 100+ iterations
  
  - [x] 10.5 Write test for row identifier tracking (Property 4)
    - **Property 4: Unique Row Identifiers**
    - **Validates: Requirements 5.5**
    - Test each row has unique index
    - Test row identifiers persist across add/remove operations
    - Test row identifiers correctly identify row position
    - Run test 100+ iterations with various operations

- [x] 11. Write unit tests for validation logic
  - [x] 11.1 Write test for empty task description rejection (Property 5)
    - **Property 5: Task Description Validation**
    - **Validates: Requirements 4.1**
    - Test form submission rejected with empty task description
    - Test error message displayed inline
    - Test error message is specific and helpful
    - Run test 100+ iterations
  
  - [x] 11.2 Write test for invalid datetime format rejection (Property 6)
    - **Property 6: Datetime Format Validation**
    - **Validates: Requirements 4.2**
    - Test form submission rejected with invalid datetime format
    - Test error message displayed inline
    - Test valid datetime formats are accepted
    - Run test 100+ iterations with various invalid formats
  
  - [x] 11.3 Write test for all-empty form rejection (Property 7)
    - **Property 7: Submission Prevention on Invalid Rows**
    - **Validates: Requirements 4.4**
    - Test form submission prevented when all rows empty
    - Test message indicates at least one valid task required
    - Test form submission allowed with at least one valid row
    - Run test 100+ iterations
  
  - [x] 11.4 Write test for error message clearing (Property 8)
    - **Property 8: Error Message Clearing**
    - **Validates: Requirements 4.6**
    - Test error message appears on invalid input
    - Test error message disappears when field corrected
    - Test error message reappears if field becomes invalid again
    - Run test 100+ iterations
  
  - [x] 11.5 Write test for form input preservation (Property 9)
    - **Property 9: Form Input Preservation**
    - **Validates: Requirements 7.5**
    - Test form data preserved on validation failure
    - Test user can correct errors without re-entering all data
    - Test row order and data integrity maintained
    - Run test 100+ iterations with various data combinations

- [x] 12. Write unit tests for bulk task creation
  - [x] 12.1 Write test for single task creation
    - Test creating one task via modal
    - Verify task created in database with correct data
    - Verify task has correct admission_id
    - Verify task status is 'pending'
  
  - [x] 12.2 Write test for multiple task creation (Property 10)
    - **Property 10: Bulk Task Creation**
    - **Validates: Requirements 3.2, 3.3**
    - Test creating multiple tasks in single submission
    - Verify all tasks created in database
    - Verify each task has correct data
    - Verify all tasks linked to correct admission
    - Run test 100+ iterations with various task counts (1-10)
  
  - [x] 12.3 Write test for atomic transaction (Property 11)
    - **Property 11: Atomic Transaction**
    - **Validates: Requirements 9.5**
    - Test all tasks created or none created (no partial creation)
    - Simulate database error during task creation
    - Verify transaction rolled back on error
    - Verify no tasks created when error occurs
    - Run test 100+ iterations
  
  - [x] 12.4 Write test for task persistence (Property 12)
    - **Property 12: Task Persistence**
    - **Validates: Requirements 9.1**
    - Test task created via modal persists in database
    - Query database immediately after creation
    - Verify all submitted data intact
    - Verify task can be retrieved by admission_id
    - Run test 100+ iterations
  
  - [x] 12.5 Write test for null due_at handling (Property 13)
    - **Property 13: Null Due At Handling**
    - **Validates: Requirements 9.4**
    - Test task created without due_at has NULL in database
    - Test task created with due_at has correct datetime
    - Verify datetime stored in correct timezone
    - Run test 100+ iterations with various datetime values

- [x] 13. Write unit tests for event handling and notifications
  - [x] 13.1 Write test for success notification
    - Test success notification dispatched after task creation
    - Verify notification message includes task count
    - Verify notification type is 'success'
  
  - [x] 13.2 Write test for modal closure event
    - Test close-modal event dispatched after successful creation
    - Verify modal closes without user action
  
  - [x] 13.3 Write test for component refresh event
    - Test refreshNursingTasks event dispatched after creation
    - Verify NursingTasks component receives refresh event
  
  - [x] 13.4 Write test for error notification
    - Test error notification dispatched on validation failure
    - Test error notification dispatched on database error
    - Verify error message is descriptive

- [x] 14. Write property-based tests for validation consistency (Property 15)
  - [x] 14.1 Write test for validation consistency (Property 15)
    - **Property 15: Validation Consistency**
    - **Validates: Requirements 10.5**
    - Test modal form validation rules match inline form rules
    - Test both forms reject same invalid data
    - Test both forms accept same valid data
    - Run test 100+ iterations with various data combinations

- [x] 15. Write integration tests for modal AJAX loading
  - [x] 15.1 Write test for modal AJAX loading
    - Test modal loads via AJAX with correct URL
    - Verify modal size is set to modal-lg
    - Verify form HTML is returned (not full page)
    - Verify Livewire component is properly initialized
  
  - [x] 15.2 Write test for modal closure after successful creation
    - Test modal closes after successful task creation
    - Verify close-modal event is dispatched
    - Verify modal remains open on validation failure
  
  - [x] 15.3 Write test for component refresh after creation (Property 14)
    - **Property 14: Component Refresh After Creation**
    - **Validates: Requirements 9.2, 10.2**
    - Test NursingTasks component refreshes after modal submission
    - Verify newly created tasks appear in task list
    - Verify task list displays all tasks (inline + modal created)
    - Run test 100+ iterations

- [x] 16. Write integration tests for coexistence with inline form
  - [x] 16.1 Write test for button coexistence
    - Test "Add Task" button and "Add Bulk Tasks" button both present
    - Test both buttons are functional
    - Test buttons don't interfere with each other
  
  - [x] 16.2 Write test for independent operation
    - Test inline form and modal form operate independently
    - Test tasks created via inline form don't affect modal
    - Test tasks created via modal don't affect inline form
    - Test both methods create tasks with same validation rules

- [x] 17. Write accessibility tests
  - [x] 17.1 Write test for semantic HTML
    - Test form uses `<form>` element
    - Test all inputs have associated `<label>` elements
    - Test labels have `for` attributes linking to input ids
    - Test modal title uses appropriate heading level
  
  - [x] 17.2 Write test for ARIA attributes
    - Test error messages have `aria-describedby` attributes
    - Test inputs reference error messages via aria-describedby
    - Test form is keyboard navigable
    - Test focus states are visible
  
  - [x] 17.3 Write test for responsive design
    - Test form is usable on mobile (320px width)
    - Test form is usable on tablet (768px width)
    - Test form is usable on desktop (1024px+ width)
    - Test form rows are clearly separated on all screen sizes

- [x] 18. Write end-to-end tests
  - [x] 18.1 Write test for single task creation flow
    - Navigate to admission show view
    - Click "Add Bulk Tasks" button
    - Enter task description
    - Click "Create Tasks"
    - Verify modal closes
    - Verify success notification appears
    - Verify task appears in task list
  
  - [x] 18.2 Write test for multiple task creation flow
    - Navigate to admission show view
    - Click "Add Bulk Tasks" button
    - Enter first task description
    - Click "Add Another Task"
    - Enter second task description
    - Click "Create Tasks"
    - Verify both tasks appear in task list
    - Verify success notification shows "2 nursing tasks created"
  
  - [x] 18.3 Write test for validation error flow
    - Navigate to admission show view
    - Click "Add Bulk Tasks" button
    - Leave task description empty
    - Click "Create Tasks"
    - Verify error message appears
    - Verify form data preserved
    - Enter task description
    - Verify error message disappears
    - Click "Create Tasks"
    - Verify task created successfully
  
  - [x] 18.4 Write test for modal cancellation
    - Navigate to admission show view
    - Click "Add Bulk Tasks" button
    - Enter task description
    - Click "Cancel" button
    - Verify modal closes
    - Verify task not created
    - Verify task list unchanged

- [x] 19. Checkpoint - Verify all tests pass
  - Run all unit tests and verify they pass
  - Run all property-based tests with 100+ iterations each
  - Run all integration tests and verify they pass
  - Run all accessibility tests and verify compliance
  - Run all end-to-end tests and verify complete workflows
  - Verify test coverage is comprehensive
  - Ask the user if questions arise.

- [x] 20. Final integration and verification
  - [x] 20.1 Verify modal integrates with global modal system
    - Test modal loads via AJAX with correct URL
    - Test modal closes after successful creation
    - Test modal remains open on validation failure
    - Test success notification displays correctly
  
  - [x] 20.2 Verify coexistence with inline task creation
    - Test "Add Task" button and "Add Bulk Tasks" button both work
    - Test tasks created via both methods appear in task list
    - Test both methods follow same validation rules
    - Test both methods create tasks with same data structure
  
  - [x] 20.3 Verify accessibility compliance
    - Test form is keyboard navigable
    - Test form works with screen readers
    - Test form is responsive on all screen sizes
    - Test error messages are accessible
  
  - [x] 20.4 Verify data consistency
    - Test all tasks created via modal persist in database
    - Test tasks have correct admission_id
    - Test tasks have correct status ('pending')
    - Test tasks have correct due_at (or NULL)
    - Test no partial task creation occurs

- [x] 21. Final checkpoint - Ensure all tests pass and feature is complete
  - Run full test suite and verify all tests pass
  - Verify no regressions in existing functionality
  - Verify modal works end-to-end
  - Verify accessibility compliance
  - Verify data consistency and integrity
  - Ask the user if questions arise.

## Notes

- All tasks marked with `*` are optional and can be skipped for faster MVP, but are recommended for production quality
- Each task references specific requirements for traceability
- Property-based tests MUST run 100+ iterations to ensure correctness across diverse inputs
- All property tests reference their corresponding design document property number
- Checkpoints ensure incremental validation and early error detection
- The implementation follows existing patterns in the codebase (Livewire, Bootstrap, Laravel)
- Atomic transactions ensure data consistency during bulk task creation
- Modal integrates seamlessly with existing global modal system
- Inline and modal task creation methods coexist without conflicts
- All validation rules are consistent between modal and inline forms

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1", "1.2", "1.3"] },
    { "id": 1, "tasks": ["2.1", "2.2", "2.3"] },
    { "id": 2, "tasks": ["3.1", "3.2", "3.3"] },
    { "id": 3, "tasks": ["4.1", "4.2", "4.3"] },
    { "id": 4, "tasks": ["5.1", "5.2", "5.3"] },
    { "id": 5, "tasks": ["6.1", "6.2", "6.3", "6.4", "6.5"] },
    { "id": 6, "tasks": ["7.1", "7.2", "7.3"] },
    { "id": 7, "tasks": ["8.1", "8.2", "8.3"] },
    { "id": 8, "tasks": ["10.1", "10.2", "10.3", "10.4", "10.5"] },
    { "id": 9, "tasks": ["11.1", "11.2", "11.3", "11.4", "11.5"] },
    { "id": 10, "tasks": ["12.1", "12.2", "12.3", "12.4", "12.5"] },
    { "id": 11, "tasks": ["13.1", "13.2", "13.3", "13.4"] },
    { "id": 12, "tasks": ["14.1"] },
    { "id": 13, "tasks": ["15.1", "15.2", "15.3"] },
    { "id": 14, "tasks": ["16.1", "16.2"] },
    { "id": 15, "tasks": ["17.1", "17.2", "17.3"] },
    { "id": 16, "tasks": ["18.1", "18.2", "18.3", "18.4"] },
    { "id": 17, "tasks": ["20.1", "20.2", "20.3", "20.4"] }
  ]
}
```
