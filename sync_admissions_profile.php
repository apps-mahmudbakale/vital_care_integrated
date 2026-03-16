<?php
$patientShow = file_get_contents('resources/views/patients/show.blade.php');
$admissionShow = file_get_contents('resources/views/admissions/show.blade.php');

// Extract Header & Financial Cards from admissionShow
preg_match('/<!-- Header -->.*?<!--\/ Financial Summary Cards -->/s', $admissionShow, $admissionHeaderAndCardsMatch);
$admissionHeaderAndCards = $admissionHeaderAndCardsMatch[0];

// Extract Nursing Tabs (Tasks, Notes, Progress Reports) from admissionShow
preg_match('/<li class="nav-item">\s*<button class="nav-link active" id="nursing-tasks-tab".*?<\/button>\s*<\/li>\s*<li class="nav-item">\s*<button class="nav-link" id="nursing-notes-tab".*?<\/button>\s*<\/li>\s*<li class="nav-item">\s*<button class="nav-link" id="progress-reports-tab".*?<\/button>\s*<\/li>/s', $admissionShow, $nursingTabsMatch);
$nursingTabs = $nursingTabsMatch[0];

// Extract Nursing Tab Panes from admissionShow
preg_match('/<!-- Nursing Tasks Tab -->.*?<!-- Core Info Tab -->/s', $admissionShow, $nursingPanesMatch);
$nursingPanes = str_replace('<!-- Core Info Tab -->', '', $nursingPanesMatch[0]);

// Now we replace in patientShow
// 1. Replace the Header & Financial Cards
$syncedShow = preg_replace('/<!-- Header -->.*?<!--\/ Financial Summary Cards -->/s', $admissionHeaderAndCards, $patientShow);

// 2. Insert Nursing Tabs at the beginning of the ul list
// Find <ul class="nav nav-tabs... >
$syncedShow = preg_replace('/(<ul class="nav nav-tabs[^>]*>)/', "$1\n                    " . $nursingTabs, $syncedShow);

// In patients/show.blade.php, the "Overview" tab is active. We should remove the "active" class and "aria-selected='true'" from Overview,
// and set aria-selected='false' since Nursing Tasks is now the active one.
$syncedShow = str_replace(
    '<button class="nav-link active" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button" role="tab" aria-controls="overview" aria-selected="true">',
    '<button class="nav-link" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button" role="tab" aria-controls="overview" aria-selected="false">',
    $syncedShow
);

// 3. Insert Nursing Tab Panes at the beginning of tab-content
$syncedShow = preg_replace('/(<div class="tab-content">)/', "$1\n                    " . trim($nursingPanes), $syncedShow);

// In patients/show.blade.php, the "Overview" pane is active. We should remove "show active" from it.
$syncedShow = str_replace(
    '<div class="tab-pane fade show active" id="overview" role="tabpanel" aria-labelledby="overview-tab">',
    '<div class="tab-pane fade" id="overview" role="tabpanel" aria-labelledby="overview-tab">',
    $syncedShow
);

file_put_contents('resources/views/admissions/show.blade.php', $syncedShow);
echo "Synced admissions profile with patient profile!\n";
