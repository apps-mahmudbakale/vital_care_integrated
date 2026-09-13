# Nursing Notes Modal - Requirements

## Overview
Convert the existing nursing notes feature from an inline form within the admissions tab to a modal dialog that integrates with the global modal system. The modal will use the Trix rich text editor for enhanced note formatting capabilities.

## Functional Requirements

### 1. Modal Integration
- **FR1.1**: Modal must integrate with the existing global modal system
- **FR1.2**: Modal must be triggered by an "Add Nursing Note" button in the nursing notes tab
- **FR1.3**: Modal must load via AJAX without page reload
- **FR1.4**: Modal must close automatically after successful note creation
- **FR1.5**: Modal must support cancellation without saving

### 2. Rich Text Editing
- **FR2.1**: Use Trix editor for note content input
- **FR2.2**: Trix editor must support text formatting (bold, italic, underline, lists, etc.)
- **FR2.3**: Trix editor must have a minimum height of 250px
- **FR2.4**: File upload functionality must be disabled in Trix editor
- **FR2.5**: Editor must preserve formatting when displaying saved notes

### 3. Note Creation
- **FR3.1**: User must be able to create a new nursing note via the modal
- **FR3.2**: Note content is required (cannot be empty or whitespace-only)
- **FR3.3**: Note must be associated with the current admission
- **FR3.4**: Note must be associated with the authenticated user
- **FR3.5**: Note creation must be atomic (all-or-nothing)
- **FR3.6**: Timestamp must be automatically recorded on creation

### 4. Note Display
- **FR4.1**: Notes must be displayed in reverse chronological order (newest first)
- **FR4.2**: Each note must show the creator's name
- **FR4.3**: Each note must show the creation timestamp
- **FR4.4**: Note content must preserve formatting from Trix editor
- **FR4.5**: Notes must be displayed in a timeline format

### 5. Note Management
- **FR5.1**: Users can delete their own notes
- **FR5.2**: Admins can delete any note
- **FR5.3**: Delete action must require confirmation
- **FR5.4**: Deletion must be immediate and atomic
- **FR5.5**: Component must refresh after deletion

### 6. User Feedback
- **FR6.1**: Success notification must display after note creation
- **FR6.2**: Error notification must display if note creation fails
- **FR6.3**: Loading state must be visible during submission
- **FR6.4**: Validation errors must be displayed inline

### 7. Accessibility & Responsive Design
- **FR7.1**: Modal must use semantic HTML structure
- **FR7.2**: Modal must include proper ARIA attributes
- **FR7.3**: Modal must be responsive on mobile devices
- **FR7.4**: Trix editor must be keyboard accessible
- **FR7.5**: Focus management must be implemented for modal

## Non-Functional Requirements

### Performance
- **NFR1.1**: Modal must load within 500ms
- **NFR1.2**: Note creation must complete within 1 second
- **NFR1.3**: Component refresh must be optimized to avoid unnecessary re-renders

### Security
- **NFR2.1**: User authentication must be verified before note creation
- **NFR2.2**: Authorization must be checked for note deletion
- **NFR2.3**: Input must be sanitized to prevent XSS attacks
- **NFR2.4**: CSRF protection must be implemented

### Compatibility
- **NFR3.1**: Must work with existing Trix editor setup
- **NFR3.2**: Must be compatible with the global modal system
- **NFR3.3**: Must not conflict with existing nursing notes tab display
- **NFR3.4**: Must support all modern browsers

## Data Requirements

### Input Data
- Admission ID (required)
- Note content (required, non-empty string)
- User ID (automatically set from auth)

### Output Data
- Nursing note record with:
  - ID
  - Admission ID
  - User ID
  - Note content (HTML from Trix)
  - Created timestamp
  - Updated timestamp

## Integration Points

### Existing Components
- Global modal system (for modal display)
- Trix editor component (for rich text editing)
- NursingNotes Livewire component (for note display)
- Admission model (for data association)
- User model (for creator information)

### Events
- `notify` - for success/error notifications
- `close-modal` - to close the modal after submission
- `refreshNursingNotes` - to refresh the notes display

## Success Criteria

1. Modal opens when "Add Nursing Note" button is clicked
2. Trix editor displays with full formatting capabilities
3. Note can be created and saved successfully
4. Success notification appears after creation
5. Modal closes automatically
6. New note appears in the timeline immediately
7. Note formatting is preserved in display
8. Users can delete their own notes
9. Admins can delete any note
10. All tests pass with 100% coverage
