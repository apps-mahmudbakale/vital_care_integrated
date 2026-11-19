<?php

namespace App\Livewire;

/**
 * Backwards-compatible alias for the legacy component name.
 *
 * The original component performed unauthorised status changes and copied a
 * catalog price straight into `amount_billed`. All behaviour now lives in the
 * permission-gated SessionList component and DialysisSessionService; keeping
 * this alias ensures no stale view can bypass those guards.
 */
class DialysisSessions extends \App\Livewire\Dialysis\SessionList
{
    //
}
