@php echo '<' . '?xml version="1.0" encoding="utf-8"?' . '>'; @endphp
<manifest xmlns="http://www.weasis.org/xsd/2.5" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
    <arcQuery arcId="1000" baseUrl="{{ asset('storage') }}">
        <Patient PatientBirthDate="{{ $radiologyRequest->patient->dob ? $radiologyRequest->patient->dob->format('Ymd') : '' }}" 
                 PatientID="{{ $radiologyRequest->patient->hospital_no }}" 
                 PatientName="{{ $radiologyRequest->patient->user->FullName() }}" 
                 PatientSex="{{ $radiologyRequest->patient->gender == 'Male' ? 'M' : ($radiologyRequest->patient->gender == 'Female' ? 'F' : 'O') }}">
            <Study StudyDate="{{ $radiologyRequest->created_at->format('Ymd') }}" 
                   StudyDescription="{{ $radiologyRequest->test->name }}" 
                   StudyID="{{ $radiologyRequest->id }}" 
                   StudyInstanceUID="1.2.{{ $radiologyRequest->id }}.{{ time() }}" 
                   StudyTime="{{ $radiologyRequest->created_at->format('His') }}">
                <Series Modality="OT" 
                        SeriesDescription="{{ $radiologyRequest->test->name }}" 
                        SeriesInstanceUID="1.2.{{ $radiologyRequest->id }}.1.{{ time() }}" 
                        SeriesNumber="1">
                    @foreach($files as $index => $file)
                    <Instance DirectDownloadFile="{{ str_replace(asset('storage'), '', $file['url']) }}" 
                              InstanceNumber="{{ $index + 1 }}" 
                              SOPInstanceUID="1.2.{{ $radiologyRequest->id }}.1.1.{{ $index + 1 }}.{{ time() }}"/>
                    @endforeach
                </Series>
            </Study>
        </Patient>
    </arcQuery>
</manifest>
