<?php

namespace Tests\Concerns;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

trait FakesOrthanc
{
    protected string $orthancUrl = 'http://orthanc.test:8042';

    protected string $studyInstanceUid = '1.2.840.113619.2.55.3.604688435.782.1.1';

    /**
     * Point the service at a fake Orthanc and make it accept uploads,
     * resolving a study the same way the real archive does.
     */
    protected function fakeOrthanc(): void
    {
        config(['orthanc.url' => $this->orthancUrl]);

        Http::fake([
            $this->orthancUrl.'/instances' => Http::response([
                [
                    'ID' => 'instance-1',
                    'ParentPatient' => 'patient-1',
                    'ParentStudy' => 'study-1',
                ],
            ]),
            $this->orthancUrl.'/patients/patient-1' => Http::response([
                'MainDicomTags' => ['PatientID' => 'HN-000123'],
            ]),
            $this->orthancUrl.'/studies/study-1' => Http::response([
                'MainDicomTags' => ['StudyInstanceUID' => $this->studyInstanceUid],
            ]),
        ]);
    }

    /**
     * Make Orthanc reject the upload, as it would when the archive is unhealthy.
     */
    protected function fakeOrthancUploadFailure(): void
    {
        config(['orthanc.url' => $this->orthancUrl]);

        Http::fake([
            $this->orthancUrl.'/instances' => Http::response('storage is full', 500),
        ]);
    }

    /**
     * Make Orthanc accept the file but hand back a study with no usable UID.
     */
    protected function fakeOrthancWithoutStudyInstanceUid(): void
    {
        config(['orthanc.url' => $this->orthancUrl]);

        Http::fake([
            $this->orthancUrl.'/instances' => Http::response([
                ['ID' => 'instance-1', 'ParentStudy' => 'study-1'],
            ]),
            $this->orthancUrl.'/studies/study-1' => Http::response([
                'MainDicomTags' => [],
            ]),
        ]);
    }

    /**
     * Make Orthanc unreachable entirely.
     */
    protected function fakeOrthancUnreachable(): void
    {
        config(['orthanc.url' => $this->orthancUrl]);

        Http::fake(function () {
            throw new ConnectionException('Connection refused');
        });
    }

    /**
     * A stand-in DICOM study file that satisfies the mimes:dcm,zip rule.
     */
    protected function dicomFile(string $name = 'study.dcm')
    {
        return \Illuminate\Http\UploadedFile::fake()->create($name, 128, 'application/dicom');
    }
}
