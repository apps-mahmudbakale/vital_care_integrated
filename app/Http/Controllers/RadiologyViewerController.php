<?php

namespace App\Http\Controllers;

use App\Models\RadiologyRequest;
use Illuminate\Http\Request;

class RadiologyViewerController extends Controller
{
    /**
     * Display the OHIF viewer for a specific radiology request.
     */
    public function show(RadiologyRequest $radiologyRequest, Request $request)
    {
        $radiologyRequest->load('result');
        $result = $radiologyRequest->result;

        if (!$result || !$result->image) {
            return back()->with('error', 'No images found for this request.');
        }

        return view('radiology-requests.viewer', [
            'radiologyRequest' => $radiologyRequest,
        ]);
    }

    public function dicomJson(RadiologyRequest $radiologyRequest)
    {
        $result = $radiologyRequest->result;
        $basePath = $result->image;
        $fullPath = storage_path('app/public/' . $basePath);
        
        $files = [];
        if (!is_dir($fullPath)) {
            $files[] = [
                'name' => basename($basePath),
                'url' => asset('storage/' . $basePath)
            ];
        } else {
            $allFiles = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($fullPath));
            foreach ($allFiles as $file) {
                if ($file->isFile() && strtolower($file->getExtension()) === 'dcm') {
                    $relative = str_replace($fullPath . DIRECTORY_SEPARATOR, '', $file->getPathname());
                    $files[] = [
                        'name' => $relative,
                        'url' => asset('storage/' . $basePath . '/' . str_replace(DIRECTORY_SEPARATOR, '/', $relative))
                    ];
                }
            }
        }

        $studyInstanceUID = "1.2.826.0.1.3680043.8.498." . $radiologyRequest->id;
        $seriesInstanceUID = $studyInstanceUID . ".1";

        $instances = [];
        foreach ($files as $index => $file) {
            $instances[] = [
                'metadata' => [
                    'StudyInstanceUID' => $studyInstanceUID,
                    'SeriesInstanceUID' => $seriesInstanceUID,
                    'SOPInstanceUID' => $seriesInstanceUID . "." . ($index + 1),
                    'InstanceNumber' => $index + 1,
                    'SOPClassUID' => '1.2.840.10008.5.1.4.1.1.2',
                    'Rows' => 512,
                    'Columns' => 512,
                    'PhotometricInterpretation' => 'MONOCHROME2',
                    'BitsAllocated' => 16,
                    'BitsStored' => 16,
                    'PixelRepresentation' => 1,
                    'SamplesPerPixel' => 1,
                    'Modality' => 'CT',
                ],
                'url' => 'dicomweb:' . $file['url']
            ];
        }

        $json = [
            'studies' => [
                [
                    'StudyInstanceUID' => $studyInstanceUID,
                    'StudyDate' => $radiologyRequest->created_at->format('Ymd'),
                    'StudyTime' => $radiologyRequest->created_at->format('His'),
                    'PatientName' => $radiologyRequest->patient->user->FullName(),
                    'PatientID' => $radiologyRequest->patient->hospital_no,
                    'AccessionNumber' => $radiologyRequest->request_ref,
                    'PatientSex' => substr($radiologyRequest->patient->gender, 0, 1) ?: 'O',
                    'PatientBirthDate' => $radiologyRequest->patient->dob ? $radiologyRequest->patient->dob->format('Ymd') : '',
                    'NumInstances' => count($instances),
                    'Modalities' => 'CT',
                    'series' => [
                        [
                            'SeriesInstanceUID' => $seriesInstanceUID,
                            'SeriesNumber' => 1,
                            'Modality' => 'CT',
                            'SeriesDescription' => $radiologyRequest->test->name,
                            'instances' => $instances
                        ]
                    ]
                ]
            ]
        ];

        return response()->json($json);
    }

    private function discoverStudyUID($radiologyRequest)
    {
        return "2.16.840.1.114362.1.11972228.22789312658.616067305.306.2"; 
    }
}
