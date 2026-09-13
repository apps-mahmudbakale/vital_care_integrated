# Requirements Document

## Introduction

This feature adds a modal dialog for creating nursing tasks in bulk from the admission show view. The modal leverages the existing global modal system used throughout the EMR application, allowing nurses to efficiently create multiple nursing tasks at once for an admitted patient. The modal integrates seamlessly with the current nursing tasks management system and follows established UI/UX patterns in the application.

## Glossary

- **Admission**: An inpatient record representing a patient's hospital stay, identified by admission ID.
- **Nursing_Task**: A discrete unit of work assigned to nursing staff for a patient during their admission, with properties including task description, due date/time, and completion status.
- **Global_Modal**: The reusable modal dialog system (`#global-modal`) used throughout the application for forms and dialogs, triggered via data attributes on buttons.
- **Bulk_Creation**: The ability to create multiple Nursing_Tasks in a single modal interaction without closing and reopening the modal.
- **Modal_Dialog**: The Bootstrap modal component that displays the task creation form to the user.
- **Task_Description**: A text field containing the nursing task instruction (e.g., "Administer Paracetamol 500mg").
- **Due_At**: An optional datetime field specifying when the Nursing_Task should be completed.
- **Status**: The completion state of a Nursing_Task, with values "pending" or "completed".
- **Admission_View**: The patient profile page (`/admissions/{id}`) displaying admission details and related information in tabs.
- **Nursing_Tasks_Tab**: The tab in the Admission_View containing the Nursing_Tasks Livewire component and task management interface.

## Requirements

### Requirement 1: Modal Trigger Button

**User Story:** As a nurse, I want to click a button in the Nursing Tasks tab to open a modal for creating tasks, so that I can quickly add new nursing tasks without navigating away from the admission view.

#### Acceptance Criteria

1. WHEN the Nursing_Tasks_Tab is displayed in the Admission_View, THE Nursing_Tasks component SHALL display a button labeled "Add Bulk Tasks" or similar action-oriented text.
2. WHEN the "Add Bulk Tasks" button is clicked, THE Global_Modal SHALL open with the Nursing_Tasks_Modal form loaded.
3. THE button SHALL be positioned in the card header alongside or near the existing "Add Task" button for consistency.
4. THE button SHALL use the Bootstrap primary button style (`btn btn-primary`) to match existing UI patterns.
5. THE button SHALL include an appropriate icon (e.g., `ti tabler-plus` or `ti tabler-list-check`) to indicate task creation.

---

### Requirement 2: Modal Form Structure

**User Story:** As a nurse, I want a modal form that allows me to enter multiple nursing tasks at once, so that I can efficiently create several tasks in a single interaction.

#### Acceptance Criteria

1. THE Nursing_Tasks_Modal form SHALL display a title indicating its purpose (e.g., "Create Nursing Tasks").
2. THE form SHALL contain a repeating section or dynamic list where each row represents one Nursing_Task to be created.
3. EACH row in the form SHALL include:
   - A Task_Description input field (required, text input)
   - A Due_At input field (optional, datetime picker)
   - A delete/remove button to remove that row from the form
4. THE form SHALL display at least one empty row by default when the modal opens.
5. THE form SHALL include an "Add Another Task" button that appends a new empty row to the form without submitting.
6. THE form SHALL include a "Create Tasks" submit button that creates all tasks in the list.
7. THE form SHALL include a "Cancel" button that closes the modal without saving.

---

### Requirement 3: Bulk Task Creation

**User Story:** As a nurse, I want to create multiple nursing tasks at once and have them all saved together, so that I can efficiently manage task creation for complex patient care scenarios.

#### Acceptance Criteria

1. WHEN the nurse fills in one or more task rows and clicks "Create Tasks", THE Modal_Dialog SHALL validate all rows before submission.
2. WHEN all rows are valid, THE Nursing_Tasks component SHALL create all Nursing_Tasks in a single operation (or atomic transaction if possible).
3. EACH created Nursing_Task SHALL have:
   - The correct Admission_ID linked to the current admission
   - The Task_Description from the form row
   - The Due_At datetime from the form row (or NULL if not provided)
   - A Status of "pending"
4. WHEN all tasks are created successfully, THE Modal_Dialog SHALL close automatically.
5. WHEN all tasks are created successfully, THE Nursing_Tasks_Tab content SHALL refresh to display the newly created tasks.
6. WHEN all tasks are created successfully, THE user SHALL see a success notification confirming the number of tasks created.

---

### Requirement 4: Form Validation

**User Story:** As a nurse, I want the form to validate my input before creating tasks, so that I don't accidentally create invalid or incomplete tasks.

#### Acceptance Criteria

1. WHEN a row has an empty Task_Description field and the user attempts to submit, THE form SHALL display an error message for that row indicating the field is required.
2. WHEN a row has an invalid Due_At datetime format, THE form SHALL display an error message indicating the datetime format is invalid.
3. WHEN a row has a Due_At datetime in the past, THE form SHALL display a warning (but allow submission, as past-due tasks may be intentional).
4. IF all rows are empty or invalid, THE form SHALL prevent submission and display a message indicating at least one valid task is required.
5. THE validation errors SHALL be displayed inline near the affected field or row.
6. WHEN the user corrects an error, THE error message SHALL disappear.

---

### Requirement 5: Dynamic Row Management

**User Story:** As a nurse, I want to add and remove task rows dynamically, so that I can create exactly the number of tasks I need without unnecessary empty rows.

#### Acceptance Criteria

1. WHEN the user clicks "Add Another Task", THE form SHALL append a new empty row with Task_Description and Due_At fields.
2. WHEN the user clicks the delete/remove button on a row, THE row SHALL be removed from the form immediately.
3. THE form SHALL always display at least one row (the user cannot delete all rows).
4. IF the user attempts to delete the last remaining row, THE form SHALL prevent deletion and display a message indicating at least one task row is required.
5. EACH row SHALL have a unique identifier or index to track its position in the form.

---

### Requirement 6: Modal Integration with Global Modal System

**User Story:** As a developer, I want the Nursing_Tasks_Modal to follow the existing global modal pattern, so that the implementation is consistent with other modals in the application.

#### Acceptance Criteria

1. THE Nursing_Tasks_Modal form SHALL be loaded via AJAX into the Global_Modal using the existing data-url pattern.
2. THE modal trigger button SHALL use `data-bs-toggle="modal"`, `data-bs-target="#global-modal"`, and `data-url` attributes to trigger the modal.
3. THE modal route SHALL return a Blade view containing the form HTML (not a full page).
4. THE Global_Modal size SHALL be set to `modal-lg` for the Nursing_Tasks_Modal (or `modal-xl` if needed for multiple rows).
5. THE modal SHALL close when the user clicks "Cancel" or when tasks are created successfully.
6. THE Livewire component handling the modal form submission SHALL emit a `close-modal` event to close the Global_Modal after successful creation.

---

### Requirement 7: User Experience and Feedback

**User Story:** As a nurse, I want clear feedback about the status of my task creation, so that I know whether my actions succeeded or failed.

#### Acceptance Criteria

1. WHEN the user submits the form, THE submit button SHALL be disabled and show a loading state (e.g., spinner) to prevent duplicate submissions.
2. WHEN tasks are created successfully, THE user SHALL see a success notification (e.g., SweetAlert or toast) displaying the message "X nursing tasks created successfully."
3. WHEN task creation fails due to a server error, THE user SHALL see an error notification with a descriptive message.
4. WHEN the modal closes after successful creation, THE Nursing_Tasks_Tab SHALL automatically refresh to show the newly created tasks.
5. THE form SHALL preserve the user's input if validation fails, allowing them to correct errors without re-entering all data.

---

### Requirement 8: Accessibility and Responsive Design

**User Story:** As a user with accessibility needs, I want the modal form to be accessible and usable on different screen sizes, so that I can create tasks regardless of my device or assistive technology.

#### Acceptance Criteria

1. THE modal form SHALL be fully responsive and usable on mobile, tablet, and desktop screen sizes.
2. EACH form field SHALL have an associated `<label>` element with a `for` attribute linking to the input's `id`.
3. THE form SHALL use semantic HTML (e.g., `<form>`, `<fieldset>`, `<legend>` where appropriate).
4. THE modal title SHALL be marked with an appropriate heading level (e.g., `<h5>` or `<h6>`).
5. THE submit and cancel buttons SHALL be keyboard accessible and have clear focus states.
6. THE form rows SHALL be clearly separated and distinguishable, especially on smaller screens.
7. ERROR messages SHALL be associated with their fields using `aria-describedby` or similar ARIA attributes.

---

### Requirement 9: Data Persistence and Consistency

**User Story:** As a nurse, I want to be confident that all tasks I create are saved correctly and appear in the task list, so that I can rely on the system for task management.

#### Acceptance Criteria

1. WHEN tasks are created via the modal, THE Nursing_Tasks database table SHALL contain all submitted tasks with correct data.
2. WHEN the Nursing_Tasks_Tab refreshes after modal submission, THE newly created tasks SHALL appear in the task list immediately.
3. WHEN a task is created with a Due_At datetime, THE datetime SHALL be stored in the database in the correct timezone.
4. WHEN a task is created without a Due_At datetime, THE Due_At field SHALL be NULL in the database.
5. THE task creation operation SHALL be atomic (all tasks created or none created) to prevent partial failures.

---

### Requirement 10: Integration with Existing Nursing Tasks Component

**User Story:** As a developer, I want the modal to integrate seamlessly with the existing Nursing_Tasks Livewire component, so that the modal and inline task creation work together without conflicts.

#### Acceptance Criteria

1. THE existing "Add Task" button (inline form) and the new "Add Bulk Tasks" button SHALL coexist in the Nursing_Tasks_Tab without conflicts.
2. WHEN tasks are created via the modal, THE Nursing_Tasks component SHALL refresh and display all tasks (both inline-created and modal-created).
3. WHEN tasks are created via the inline form, THE modal form SHALL not be affected or pre-populated.
4. THE modal form submission SHALL use the same Livewire component or a related component to maintain consistency.
5. BOTH task creation methods (inline and modal) SHALL follow the same validation rules and data structure.

</content>
</invoke>