# Nursing Notes Modal - Design

## Architecture Overview

The nursing notes modal follows the same pattern as the nursing tasks modal, integrating with the global modal system and using Livewire for reactive updates.

```
┌─────────────────────────────────────────────────────────────┐
│ Admissions Show View                                         │
│ ┌───────────────────────────────────────────────────────┐   │
│ │ Nursing Notes Tab                                     │   │
│ │ ┌─────────────────────────────────────────────────┐   │   │
│ │ │ [Add Nursing Note] Button                       │   │   │
│ │ │ (Triggers modal via global modal system)        │   │   │
│ │ └─────────────────────────────────────────────────┘   │   │
│ │ ┌─────────────────────────────────────────────────┐   │   │
│ │ │ NursingNotes Component (Timeline Display)       │   │   │
│ │ │ - Shows existing notes                          │   │   │
│ │ │ - Allows deletion                               │   │   │
│ │ └─────────────────────────────────────────────────┘   │   │
│ └───────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│ Global Modal System                                         │
│ ┌───────────────────────────────────────────────────────┐   │
│ │ NursingNotesModal Component (Livewire)               │   │
│ │ ┌─────────────────────────────────────────────────┐   │   │
│ │ │ Modal Header                                    │   │   │
│ │ │ - Title: "Add Nursing Note"                     │   │   │
│ │ │ - Close button                                  │   │   │
│ │ ├─────────────────────────────────────────────────┤   │   │
│ │ │ Modal Body                                      │   │   │
│ │ │ ┌─────────────────────────────────────────────┐ │   │   │
│ │ │ │ Trix Editor                                 │ │   │   │
│ │ │ │ - Rich text formatting                      │ │   │   │
│ │ │ │ - Min height: 250px                         │ │   │   │
│ │ │ │ - File uploads disabled                     │ │   │   │
│ │ │ └─────────────────────────────────────────────┘ │   │   │
│ │ │ Validation Errors (if any)                      │   │   │
│ │ ├─────────────────────────────────────────────────┤   │   │
│ │ │ Modal Footer                                    │   │   │
│ │ │ [Cancel] [Save Note]                            │   │   │
│ │ └─────────────────────────────────────────────────┘   │   │
│ └───────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────┘
```

## Component Structure

### NursingNotesModal Component
**File**: `app/Livewire/Admissions/NursingNotesModal.php`

**Properties**:
- `Admission $admission` - The current admission
- `string $note` - The note content (HTML from Trix)
- `bool $isSubmitting` - Loading state during submission

**Methods**:
- `mount(Admission $admission)` - Initialize component with admission
- `submitNote()` - Validate and create the nursing note
- `render()` - Return the view

**Validation Rules**:
- `note` - required, string, max 10000 characters (to accommodate HTML)

**Events Dispatched**:
- `notify` - Success/error notifications
- `close-modal` - Close modal after successful creation
- `refreshNursingNotes` - Refresh the notes display

### NursingNotesModal View
**File**: `resources/views/livewire/admissions/nursing-notes-modal.blade.php`

**Structure**:
```
<div class="modal-content">
  <div class="modal-header">
    <h5 class="modal-title">Add Nursing Note</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
  </div>
  
  <div class="modal-body">
    <form wire:submit.prevent="submitNote">
      <div class="mb-3">
        <label class="form-label">Note Content</label>
        <x-trix-input 
          id="nursing_note_field" 
          name="note" 
          wire:model="note"
          style="min-height: 250px;"
        />
        @error('note')
          <span class="text-danger small">{{ $message }}</span>
        @enderror
      </div>
    </form>
  </div>
  
  <div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
    <button type="button" class="btn btn-primary" wire:click="submitNote" wire:loading.attr="disabled">
      <span wire:loading.remove>Save Note</span>
      <span wire:loading>
        <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
        Saving...
      </span>
    </button>
  </div>
</div>
```

## Data Flow

### Note Creation Flow
```
1. User clicks "Add Nursing Note" button
   ↓
2. Global modal system loads NursingNotesModal component via AJAX
   ↓
3. Modal displays with Trix editor
   ↓
4. User enters note content and clicks "Save Note"
   ↓
5. Livewire validates note content
   ↓
6. If valid:
   - Create NursingNote record in database
   - Dispatch success notification
   - Dispatch close-modal event
   - Dispatch refreshNursingNotes event
   ↓
7. If invalid:
   - Display validation errors inline
   - Keep modal open
   ↓
8. NursingNotes component receives refreshNursingNotes event
   ↓
9. Component reloads notes from database
   ↓
10. New note appears in timeline
```

### Note Deletion Flow
```
1. User clicks delete button on a note
   ↓
2. Confirmation dialog appears
   ↓
3. If confirmed:
   - Delete NursingNote record
   - Reload notes from database
   - Component updates automatically
   ↓
4. If cancelled:
   - No action taken
```

## Integration with Global Modal System

The modal integrates with the existing global modal system:

1. **Button in NursingNotes Component**:
   - Add "Add Nursing Note" button that triggers modal
   - Button uses data attributes to specify modal URL

2. **Route Handler**:
   - Create route that returns the NursingNotesModal component
   - Route: `GET /admissions/{admission}/nursing-notes-modal`

3. **Modal Loading**:
   - Global modal system loads component via AJAX
   - Component receives admission parameter via mount()

4. **Event Handling**:
   - Component dispatches events that global modal system listens for
   - `close-modal` event closes the modal
   - `notify` event shows notifications

## Trix Editor Integration

The Trix editor is already configured in the project:

1. **CSS**: Loaded in `layouts/app.blade.php`
2. **JS**: Loaded in `layouts/app.blade.php`
3. **Component**: `x-trix-input` Blade component available
4. **Configuration**: File uploads disabled globally

**Usage in Modal**:
```blade
<x-trix-input 
  id="nursing_note_field" 
  name="note" 
  wire:model="note"
  style="min-height: 250px;"
/>
```

## Database Considerations

The `nursing_notes` table already exists with the following structure:
- `id` - Primary key
- `admission_id` - Foreign key to admissions
- `user_id` - Foreign key to users
- `note` - Text field (stores HTML from Trix)
- `created_at` - Timestamp
- `updated_at` - Timestamp

The modal will store the HTML content from Trix directly in the `note` field.

## Accessibility Design

1. **Semantic HTML**:
   - Use proper form elements
   - Use semantic modal structure

2. **ARIA Attributes**:
   - `role="dialog"` on modal
   - `aria-labelledby` pointing to modal title
   - `aria-describedby` for error messages
   - `aria-busy` during submission

3. **Keyboard Navigation**:
   - Tab through form elements
   - Enter to submit (with Ctrl/Cmd)
   - Escape to close modal

4. **Screen Reader Support**:
   - Proper label associations
   - Error messages announced
   - Loading state announced

## Responsive Design

1. **Mobile (< 576px)**:
   - Modal takes full width with padding
   - Trix editor height adjusted for small screens
   - Buttons stack vertically

2. **Tablet (576px - 992px)**:
   - Modal width: 90% of viewport
   - Trix editor height: 250px

3. **Desktop (> 992px)**:
   - Modal width: 600px
   - Trix editor height: 250px

## Error Handling

1. **Validation Errors**:
   - Display inline below Trix editor
   - Keep modal open for correction

2. **Database Errors**:
   - Show generic error message
   - Log detailed error for debugging

3. **Network Errors**:
   - Show error notification
   - Allow user to retry

## Performance Considerations

1. **Modal Loading**:
   - Component loads via AJAX (no page reload)
   - Trix editor initialized on demand

2. **Note Creation**:
   - Atomic transaction ensures data consistency
   - Minimal database queries

3. **Component Refresh**:
   - Only refresh notes component, not entire page
   - Use Livewire's efficient update mechanism

## Testing Strategy

1. **Unit Tests**:
   - Test note creation with valid data
   - Test validation rules
   - Test authorization for deletion

2. **Feature Tests**:
   - Test modal loading via AJAX
   - Test note creation flow
   - Test note deletion flow
   - Test error handling

3. **Integration Tests**:
   - Test modal integration with global modal system
   - Test component refresh after creation
   - Test coexistence with inline notes display

4. **Accessibility Tests**:
   - Test keyboard navigation
   - Test screen reader compatibility
   - Test ARIA attributes

5. **E2E Tests**:
   - Test complete user workflows
   - Test on multiple browsers
   - Test on mobile devices
