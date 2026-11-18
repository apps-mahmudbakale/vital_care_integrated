@extends('layouts.app')

@section('title', 'Add New Patient')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="py-3 mb-4"><span class="text-muted fw-light">Patients /</span> Edit Patient</h4>

    <div class="row">
        <div class="col-md-12">
            <div class="card mb-4">
                <h5 class="card-header">Patient Registration</h5>
                <hr class="my-0">
                <div class="card-body">
                    <form action="{{ route('app.patients.update', $patient->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                      <input type="hidden" name="temp_id" value="{{$data->id}}">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="firstname">First Name <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="firstname" value="{{ old('firstname') ?? $data->firstname }}" id="firstname"
                                    class="form-control @error('firstname') is-invalid @enderror" placeholder="First Name">
                                @if ($errors->has('firstname'))
                                    <div class="text-danger">
                                        {{ $errors->first('firstname') }}
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="middlename">Middle Name</label>
                                <input type="text" name="middlename" value="{{ old('middlename') ?? $data->middlename }}" id="middlename"
                                    class="form-control" placeholder="Midddle Name">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="lastname">Last Name <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="lastname" value="{{ old('lastname') ??  $data->lastname }}" id="lastname"
                                    class="form-control  @error('lastname') is-invalid @enderror" placeholder="Last Name">
                                @if ($errors->has('lastname'))
                                    <div class="text-danger">
                                        {{ $errors->first('lastname') }}
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-4">

                                <label class="form-label" for="email">Email</label>
                                <input type="email" name="email" value="{{ old('email') ?? $data->email }}" id="email"
                                    class="form-control  @error('email') is-invalid @enderror" placeholder="Email">
                                @if ($errors->has('email'))
                                    <div class="text-danger">
                                        {{ $errors->first('email') }}
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="phone">Phone <span class="text-danger">*</span></label>
                                <input type="text" id="phone" name="phone" value="{{ old('phone') ?? $data->phone }}"
                                    class="form-control @error('phone') is-invalid @enderror" placeholder="Phone">
                                @if ($errors->has('phone'))
                                    <div class="text-danger">
                                        {{ $errors->first('phone') }}
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="gender">Gender <span class="text-danger">*</span></label>
                                <select name="gender" id="gender"
                                    class="form-control @error('gender') is-invalid @enderror">
                                  <option value="{{$data->gender}}" selected>{{$data->gender ?: 'Select Gender...'}}</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                                @if ($errors->has('gender'))
                                    <div class="text-danger">
                                        {{ $errors->first('gender') }}
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-4">
                                <label for="date_of_birth" class="form-label"> Date of Birth <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="date_of_birth" value="{{ old('date_of_birth') ?? $data->date_of_birth }}"
                                    class="form-control @error('date_of_birth') is-invalid @enderror">
                                @if ($errors->has('date_of_birth'))
                                    <div class="text-danger">
                                        {{ $errors->first('date_of_birth') }}
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="religion_id">Religion <span
                                        class="text-danger">*</span></label>
                                <select name="religion_id" id="religion_id"
                                    class="form-control @error('religion_id') is-invalid @enderror">
                                    <option value="" selected>Select Religion...</option>
                                    @foreach ($religions as $religion)
                                        <option value="{{ $religion->id }}" {{ (old('religion_id') ?? $data->religion_id) == $religion->id ? 'selected' : '' }}>{{ $religion->name }}</option>
                                    @endforeach
                                </select>
                                @if ($errors->has('religion_id'))
                                    <div class="text-danger">
                                        {{ $errors->first('religion_id') }}
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="marital_status">Marital Status <span
                                        class="text-danger">*</span></label>
                                <select name="marital_status" id="marital_status"
                                    class="form-control @error('marital_status') is-invalid @enderror">
                                    <option value="" selected>Select Marital Status...</option>
                                    <option value="Single" {{ (old('marital_status') ?? $data->marital_status) == 'Single' ? 'selected' : '' }}>Single</option>
                                    <option value="Married" {{ (old('marital_status') ?? $data->marital_status) == 'Married' ? 'selected' : '' }}>Married</option>
                                    <option value="Divorced" {{ (old('marital_status') ?? $data->marital_status) == 'Divorced' ? 'selected' : '' }}>Divorced</option>
                                </select>
                                @if ($errors->has('marital_status'))
                                    <div class="text-danger">
                                        {{ $errors->first('marital_status') }}
                                    </div>
                                @endif
                            </div>
                          <div class="col-md-4">
                            <label class="form-label" for="tribe">Tribe</label>
                            <select name="tribe" id="tribe"
                                    class="form-control @error('tribe') is-invalid @enderror">
                              <option value="" selected>Select Tribe...</option>
                              <option value="Hausa">Hausa</option>
                              <option value="Igbo">Igbo</option>
                              <option value="Yoruba">Yoruba</option>
                              <option value="Ijaw">Ijaw</option>
                              <option value="Kanuri">Kanuri</option>
                              <option value="Ibibio">Ibibio</option>
                              <option value="Fulani">Fulani</option>
                              <option value="Tiv">Tiv</option>
                              <option value="Others">Others</option>
                            </select>
                            @if ($errors->has('tribe'))
                            <div class="text-danger">
                              {{ $errors->first('tribe') }}
                            </div>
                            @endif
                          </div>
                          <div class="col-md-4">
                            <label for="disability" class="form-label">Disability</label>
                            <input name="disability" id="disability" value="{{ old('disability') }}"
                                   class="form-control @error('disability') is-invalid @enderror">
                          </div>
                            <div class="col-md-4">
                                <label for="occupation" class="form-label">Occupation <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="occupation" value="{{ old('occupation') ?? $data->occupation }}"
                                    class="form-control @error('occupation') is-invalid @enderror"
                                    placeholder="Occupation">
                                @error('occupation')
                                    <div class="text-danger">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label for="state_r" class="form-label">State of Residence<span
                                        class="text-danger">*</span></label>
                                <select name="state_of_residence" id="state_r"
                                    class="form-control @error('state_of_residence') is-invalid @enderror"
                                    x-data
                                    x-on:change="$dispatch('state-changed', { state: $event.target.value })">
                                    <option value="" selected>Select State...</option>
                                    @foreach ($states as $state)
                                        <option value="{{ $state }}" {{ (old('state_of_residence') ?? $data->state_of_residence) == $state ? 'selected' : '' }}>{{ $state }}</option>
                                    @endforeach
                                </select>
                                @error('state_of_residence')
                                    <div class="text-danger">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>
                            <div class="col-md-4"
                                x-data="{
                                    selectedLga: '{{ old('lga_of_residence') ?? $data->lga_of_residence ?? '' }}',
                                    lgas: [],
                                    lgaMap: {
                                        'Abia': ['Aba North','Aba South','Arochukwu','Bende','Ikwuano','Isiala Ngwa North','Isiala Ngwa South','Isuikwuato','Obi Ngwa','Ohafia','Osisioma','Ugwunagbo','Ukwa East','Ukwa West','Umuahia North','Umuahia South','Umu Nneochi'],
                                        'Adamawa': ['Demsa','Fufure','Ganye','Gayuk','Gombi','Grie','Hong','Jada','Lamurde','Madagali','Maiha','Mayo Belwa','Michika','Mubi North','Mubi South','Numan','Shelleng','Song','Toungo','Yola North','Yola South'],
                                        'Akwa Ibom': ['Abak','Eastern Obolo','Eket','Esit Eket','Essien Udim','Etim Ekpo','Etinan','Ibeno','Ibesikpo Asutan','Ibiono-Ibom','Ika','Ikono','Ikot Abasi','Ikot Ekpene','Ini','Itu','Mbo','Mkpat-Enin','Nsit-Atai','Nsit-Ibom','Nsit-Ubium','Obot Akara','Okobo','Onna','Oron','Oruk Anam','Udung-Uko','Ukanafun','Uruan','Urue-Offong/Oruko','Uyo'],
                                        'Anambra': ['Aguata','Anambra East','Anambra West','Anaocha','Awka North','Awka South','Ayamelum','Dunukofia','Ekwusigo','Idemili North','Idemili South','Ihiala','Njikoka','Nnewi North','Nnewi South','Ogbaru','Onitsha North','Onitsha South','Orumba North','Orumba South','Oyi'],
                                        'Bauchi': ['Alkaleri','Bauchi','Bogoro','Damban','Darazo','Dass','Gamawa','Ganjuwa','Giade','Itas/Gadau','Jama are','Katagum','Kirfi','Misau','Ningi','Shira','Tafawa Balewa','Toro','Warji','Zaki'],
                                        'Bayelsa': ['Brass','Ekeremor','Kolokuma/Opokuma','Nembe','Ogbia','Sagbama','Southern Ijaw','Yenagoa'],
                                        'Benue': ['Ado','Agatu','Apa','Buruku','Gboko','Guma','Gwer East','Gwer West','Katsina-Ala','Konshisha','Kwande','Logo','Makurdi','Obi','Ogbadibo','Ohimini','Oju','Okpokwu','Otukpo','Tarka','Ukum','Ushongo','Vandeikya'],
                                        'Borno': ['Abadam','Askira/Uba','Bama','Bayo','Biu','Chibok','Damboa','Dikwa','Gubio','Guzamala','Gwoza','Hawul','Jere','Kaga','Kala/Balge','Konduga','Kukawa','Kwaya Kusar','Mafa','Magumeri','Maiduguri','Marte','Mobbar','Monguno','Ngala','Nganzai','Shani'],
                                        'Cross River': ['Abi','Akamkpa','Akpabuyo','Bakassi','Bekwarra','Biase','Boki','Calabar Municipal','Calabar South','Etung','Ikom','Obanliku','Obubra','Obudu','Odukpani','Ogoja','Yakuur','Yala'],
                                        'Delta': ['Aniocha North','Aniocha South','Bomadi','Burutu','Ethiope East','Ethiope West','Ika North East','Ika South','Isoko North','Isoko South','Ndokwa East','Ndokwa West','Okpe','Oshimili North','Oshimili South','Patani','Sapele','Udu','Ughelli North','Ughelli South','Ukwuani','Uvwie','Warri North','Warri South','Warri South West'],
                                        'Ebonyi': ['Abakaliki','Afikpo North','Afikpo South','Ebonyi','Ezza North','Ezza South','Ikwo','Ishielu','Ivo','Izzi','Ohaozara','Ohaukwu','Onicha'],
                                        'Edo': ['Akoko-Edo','Egor','Esan Central','Esan North-East','Esan South-East','Esan West','Etsako Central','Etsako East','Etsako West','Igueben','Ikpoba Okha','Oredo','Orhionmwon','Ovia North-East','Ovia South-West','Owan East','Owan West','Uhunmwonde'],
                                        'Ekiti': ['Ado Ekiti','Efon','Ekiti East','Ekiti South-West','Ekiti West','Emure','Gbonyin','Ido Osi','Ijero','Ikere','Ikole','Ilejemeje','Irepodun/Ifelodun','Ise/Orun','Moba','Oye'],
                                        'Enugu': ['Aninri','Awgu','Enugu East','Enugu North','Enugu South','Ezeagu','Igbo Etiti','Igbo Eze North','Igbo Eze South','Isi Uzo','Nkanu East','Nkanu West','Nsukka','Oji River','Udenu','Udi','Uzo Uwani'],
                                        'FCT - Abuja': ['Abaji','Bwari','Gwagwalada','Kuje','Kwali','Municipal Area Council'],
                                        'Gombe': ['Akko','Balanga','Billiri','Dukku','Funakaye','Gombe','Kaltungo','Kwami','Nafada','Shomgom','Yamaltu/Deba'],
                                        'Imo': ['Aboh Mbaise','Ahiazu Mbaise','Ehime Mbano','Ezinihitte','Ideato North','Ideato South','Ihitte/Uboma','Ikeduru','Isiala Mbano','Isu','Mbaitoli','Ngor Okpala','Njaba','Nkwerre','Nwangele','Obowo','Oguta','Ohaji/Egbema','Okigwe','Orlu','Orsu','Oru East','Oru West','Owerri Municipal','Owerri North','Owerri West','Unuimo'],
                                        'Jagawa': ['Auyo','Babura','Birnin Kudu','Birniwa','Buji','Dutse','Gagarawa','Garki','Gumel','Guri','Gwaram','Gwiwa','Hadejia','Jahun','Kafin Hausa','Kaugama','Kazaure','Kiri Kasama','Kiyawa','Maigatari','Malam Madori','Miga','Ringim','Roni','Sule Tankarkar','Taura','Yankwashi'],
                                        'Kaduna': ['Birnin Gwari','Chikun','Giwa','Igabi','Ikara','Jaba','Jema a','Kachia','Kaduna North','Kaduna South','Kagarko','Kajuru','Kaura','Kauru','Kubau','Kudan','Lere','Makarfi','Sabon Gari','Sanga','Soba','Zangon Kataf','Zaria'],
                                        'Kano': ['Ajingi','Albasu','Bagwai','Bebeji','Bichi','Bunkure','Dala','Dambatta','Dawakin Kudu','Dawakin Tofa','Doguwa','Fagge','Gabasawa','Garko','Garun Mallam','Gaya','Gezawa','Gwale','Gwarzo','Kabo','Kano Municipal','Karaye','Kibiya','Kiru','Kumbotso','Kunchi','Kura','Madobi','Makoda','Minjibir','Nasarawa','Rano','Rimin Gado','Rogo','Shanono','Sumaila','Takai','Tarauni','Tofa','Tsanyawa','Tudun Wada','Ungogo','Warawa','Wudil'],
                                        'Katsina': ['Bakori','Batagarawa','Batsari','Baure','Bindawa','Charanchi','Dan Musa','Dandume','Danja','Daura','Dutsi','Dutsin Ma','Faskari','Funtua','Ingawa','Jibia','Kafur','Kaita','Kankara','Kankia','Katsina','Kurfi','Kusada','Mai Adua','Malumfashi','Mani','Mashi','Matazu','Musawa','Rimi','Sabuwa','Safana','Sandamu','Zango'],
                                        'Kebbi': ['Aleiro','Arewa Dandi','Argungu','Augie','Bagudo','Birnin Kebbi','Bunza','Dandi','Fakai','Gwandu','Jega','Kalgo','Koko/Besse','Maiyama','Ngaski','Sakaba','Shanga','Suru','Wasagu/Danko','Yauri','Zuru'],
                                        'Kogi': ['Adavi','Ajaokuta','Ankpa','Bassa','Dekina','Ibaji','Idah','Igalamela Odolu','Ijumu','Kabba/Bunu','Kogi','Lokoja','Mopa Muro','Ofu','Ogori/Magongo','Okehi','Okene','Olamaboro','Omala','Yagba East','Yagba West'],
                                        'Kwara': ['Asa','Baruten','Edu','Ekiti','Ifelodun','Ilorin East','Ilorin South','Ilorin West','Irepodun','Isin','Kaiama','Moro','Offa','Oke Ero','Oyun','Pategi'],
                                        'Lagos': ['Agege','Ajeromi-Ifelodun','Alimosho','Amuwo-Odofin','Apapa','Badagry','Epe','Eti Osa','Ibeju-Lekki','Ifako-Ijaiye','Ikeja','Ikorodu','Kosofe','Lagos Island','Lagos Mainland','Mushin','Ojo','Oshodi-Isolo','Shomolu','Surulere'],
                                        'Nasarawa': ['Akwanga','Awe','Doma','Karu','Keana','Keffi','Kokona','Lafia','Nasarawa','Nasarawa Egon','Obi','Toto','Wamba'],
                                        'Niger': ['Agaie','Agwara','Bida','Borgu','Bosso','Chanchaga','Edati','Gbako','Gurara','Katcha','Kontagora','Lapai','Lavun','Magama','Mariga','Mashegu','Mokwa','Moya','Paikoro','Rafi','Rijau','Shiroro','Suleja','Tafa','Wushishi'],
                                        'Ogun': ['Abeokuta North','Abeokuta South','Ado-Odo/Ota','Egbado North','Egbado South','Ewekoro','Ifo','Ijebu East','Ijebu North','Ijebu North East','Ijebu Ode','Ikenne','Imeko Afon','Ipokia','Obafemi Owode','Odeda','Odogbolu','Ogun Waterside','Remo North','Shagamu'],
                                        'Ondo': ['Akoko North-East','Akoko North-West','Akoko South-East','Akoko South-West','Akure North','Akure South','Ese Odo','Idanre','Ifedore','Ilaje','Ile Oluji/Okeigbo','Irele','Odigbo','Okitipupa','Ondo East','Ondo West','Ose','Owo'],
                                        'Osun': ['Aiyedade','Aiyedire','Atakumosa East','Atakumosa West','Boluwaduro','Boripe','Ede North','Ede South','Egbedore','Ejigbo','Ife Central','Ife East','Ife North','Ife South','Ifedayo','Ifelodun','Ila','Ilesa East','Ilesa West','Irepodun','Irewole','Isokan','Iwo','Obokun','Odo Otin','Ola Oluwa','Olorunda','Oriade','Orolu','Osogbo'],
                                        'Oyo': ['Afijio','Akinyele','Atiba','Atisbo','Egbeda','Ibadan North','Ibadan North-East','Ibadan North-West','Ibadan South-East','Ibadan South-West','Ibarapa Central','Ibarapa East','Ibarapa North','Ido','Irepo','Iseyin','Itesiwaju','Iwajowa','Kajola','Lagelu','Ogbomosho North','Ogbomosho South','Ogo Oluwa','Olorunsogo','Oluyole','Ona Ara','Orelope','Ori Ire','Oyo East','Oyo West','Saki East','Saki West','Surulere'],
                                        'Plateau': ['Barkin Ladi','Bassa','Bokkos','Jos East','Jos North','Jos South','Kanam','Kanke','Langtang North','Langtang South','Mangu','Mikang','Pankshin','Qua an Pan','Riyom','Shendam','Wase'],
                                        'Rivers': ['Abua/Odual','Ahoada East','Ahoada West','Akuku-Toru','Andoni','Asari-Toru','Bonny','Degema','Eleme','Emohua','Etche','Gokana','Ikwerre','Khana','Obio/Akpor','Ogba/Egbema/Ndoni','Ogu/Bolo','Okrika','Omuma','Opobo/Nkoro','Oyigbo','Port Harcourt','Tai'],
                                        'Sokoto': ['Binji','Bodinga','Dange Shuni','Gada','Goronyo','Gudu','Gwadabawa','Illela','Isa','Kebbe','Kware','Rabah','Sabon Birni','Shagari','Silame','Sokoto North','Sokoto South','Tambuwal','Tangaza','Tureta','Wamako','Wurno','Yabo'],
                                        'Taraba': ['Ardo Kola','Bali','Donga','Gashaka','Gassol','Ibi','Jalingo','Karim Lamido','Kumi','Lau','Sardauna','Takum','Ussa','Zing'],
                                        'Yobe': ['Bade','Bursari','Damaturu','Fika','Fune','Geidam','Gujba','Gulani','Jakusko','Karasuwa','Machina','Nangere','Nguru','Potiskum','Tarmuwa','Yunusari','Yusufari'],
                                        'Zamfara': ['Anka','Bakura','Birnin Magaji/Kiyaw','Bukkuyum','Bungudu','Gummi','Gusau','Kaura Namoda','Maradun','Maru','Shinkafi','Talata Mafara','Tsafe','Zurmi']
                                    },
                                    init() {
                                        const stateEl = document.getElementById('state_r');
                                        if (stateEl && stateEl.value) {
                                            this.lgas = this.lgaMap[stateEl.value] || [];
                                        }
                                    }
                                }"
                                x-on:state-changed.window="lgas = lgaMap[$event.detail.state] || []; selectedLga = ''">
                                <label for="lga_r" class="form-label">LGA<span class="text-danger">*</span></label>
                                <select name="lga_of_residence" id="lga_r"
                                    class="form-control @error('lga_of_residence') is-invalid @enderror"
                                    x-model="selectedLga">
                                    <option value="">Select LGA...</option>
                                    <template x-for="lga in lgas" :key="lga">
                                        <option :value="lga" x-text="lga"></option>
                                    </template>
                                    @if(old('lga_of_residence') ?? ($data->lga_of_residence ?? ''))
                                        <option value="{{ old('lga_of_residence') ?? $data->lga_of_residence }}"
                                            x-show="lgas.length === 0">
                                            {{ old('lga_of_residence') ?? $data->lga_of_residence }}
                                        </option>
                                    @endif
                                </select>
                                @error('lga_of_residence')
                                    <div class="text-danger">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label for="residential_address" class="form-label">Residential Address <span
                                        class="text-danger">*</span></label>
                                <input name="residential_address" id="residential_address" value="{{ old('residential_address') ?? $data->residential_address }}"
                                    class="form-control @error('residential_address') is-invalid @enderror">
                                @error('residential_address')
                                    <div class="text-danger">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="next_of_kin_name">Next of Kin's Name <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="next_of_kin_name" id="next_of_kin_name" value="{{ old('next_of_kin_name') }}"
                                    class="form-control @error('next_of_kin_name') is-invalid @enderror">
                                @if ($errors->has('next_of_kin_name'))
                                    <div class="text-danger">
                                        {{ $errors->first('next_of_kin_name') }}
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="next_of_kin_relationship">Next of Kin's Relationship <span
                                        class="text-danger">*</span></label>
                                <select name="next_of_kin_relationship" id="next_of_kin_relationship"
                                    class="form-control @error('next_of_kin_relationship') is-invalid @enderror">
                                    <option value="Father">Father</option>
                                    <option value="Mother">Mother</option>
                                    <option value="Husband">Husband</option>
                                    <option value="Wife">Wife</option>
                                    <option value="Son">Son</option>
                                    <option value="Daughter">Daughter</option>
                                    <option value="Brother">Brother</option>
                                    <option value="Sister">Sister</option>
                                    <option value="Other">Other</option>
                                </select>
                                @if ($errors->has('next_of_kin_relationship'))
                                    <div class="text-danger">
                                        {{ $errors->first('next_of_kin_relationship') }}
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-4">
                                <label for="next_of_kin_phone" class="form-label">Next of Kin's Phone<span
                                        class="text-danger">*</span></label>
                                <input type="text" name="next_of_kin_phone" id="next_of_kin_phone" value="{{ old('next_of_kin_phone') }}"
                                    class="form-control @error('next_of_kin_phone') is-invalid @enderror">
                                @if ($errors->has('next_of_kin_phone'))
                                    <div class="text-danger">
                                        {{ $errors->first('next_of_kin_phone') }}
                                    </div>
                                @endif
                            </div>
                            <div class="col-md-12">
                                <label for="next_of_kin_address" class="form-label">Next of Kin's Address <span
                                        class="text-danger">*</span></label>
                                <input name="next_of_kin_address" id="next_of_kin_address" value="{{ old('next_of_kin_address') }}"
                                    class="form-control @error('next_of_kin_address') is-invalid @enderror">
                                @if ($errors->has('next_of_kin_address'))
                                    <div class="text-danger">
                                        {{ $errors->first('next_of_kin_address') }}
                                    </div>
                                @endif
                            </div>
                            @if (app(App\Settings\SystemSettings::class)->insurance_billers)
                                {{-- ── Insurance / HMO Section ──────────────────────────────────────── --}}
                                <div class="col-12 mt-2 mb-1">
                                    <h6 class="text-muted fw-semibold border-bottom pb-2">
                                        <i class="ti tabler-shield-check me-1"></i> Insurance / HMO
                                    </h6>
                                </div>

                                {{-- Step 1: Insurance Provider (HMO Group) --}}
                                <div class="col-md-4"
                                     x-data="{
                                        groupId: '{{ old('hmo_id') ?? ($patient->hmo_id ?? '') }}',
                                        planId:  '{{ old('hmo_plan_id') ?? ($patient->hmo_plan_id ?? '') }}',
                                        groups: {{ $hmoGroups->map(fn($g) => [
                                            'id'    => $g->id,
                                            'name'  => $g->name,
                                            'plans' => $g->plans->map(fn($p) => ['id' => $p->id, 'name' => $p->name])->values(),
                                        ])->values()->toJson() }},
                                        get filteredPlans() {
                                            if (!this.groupId) return [];
                                            const g = this.groups.find(g => g.id == this.groupId);
                                            return g ? g.plans : [];
                                        },
                                        changeGroup() {
                                            this.planId = '';
                                        }
                                     }">
                                    <label class="form-label" for="hmo_group_select">Insurance Provider</label>
                                    <select id="hmo_group_select"
                                            name="hmo_id"
                                            class="form-control"
                                            x-model="groupId"
                                            x-on:change="changeGroup()">
                                        <option value="">-- Select Provider --</option>
                                        <template x-for="group in groups" :key="group.id">
                                            <option :value="group.id" x-text="group.name"></option>
                                        </template>
                                    </select>

                                    {{-- Step 2: Plan (filtered by group) --}}
                                    <label class="form-label mt-3" for="hmo_plan_id">Insurance Plan</label>
                                    <select id="hmo_plan_id"
                                            name="hmo_plan_id"
                                            class="form-control"
                                            x-model="planId"
                                            :disabled="!groupId">
                                        <option value="">-- Select Plan --</option>
                                        <template x-for="plan in filteredPlans" :key="plan.id">
                                            <option :value="plan.id" x-text="plan.name"></option>
                                        </template>
                                    </select>
                                    <small class="text-muted" x-show="!groupId">Select a provider first to see available plans.</small>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label" for="dependent">Dependent?</label>
                                    <select name="dependent" id="dependent" class="form-control">
                                        <option value="No" {{ (old('dependent') ?? $patient->dependent) == 'No' ? 'selected' : '' }}>No</option>
                                        <option value="Yes" {{ (old('dependent') ?? $patient->dependent) == 'Yes' ? 'selected' : '' }}>Yes</option>
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label" for="principal_id">Principal ID</label>
                                    <input type="text" name="principal_id" id="principal_id"
                                           value="{{ old('principal_id') ?? $patient->principal_id }}"
                                           class="form-control" placeholder="HMO Principal ID">
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label" for="member_no">Member No.</label>
                                    <input type="text" name="member_no" id="member_no"
                                           value="{{ old('member_no') ?? $patient->member_no }}"
                                           class="form-control" placeholder="HMO Membership Number">
                                </div>

                                <div class="col-md-8">
                                    <label class="form-label" for="plan_validity_range">Plan Validity Period</label>
                                    <input type="text" id="plan_validity_range" class="form-control"
                                           placeholder="Select start and end date">
                                    <input type="hidden" name="plan_valid_from" id="plan_valid_from"
                                           value="{{ old('plan_valid_from') ?? $patient->plan_valid_from?->format('Y-m-d') }}">
                                    <input type="hidden" name="plan_valid_to" id="plan_valid_to"
                                           value="{{ old('plan_valid_to') ?? $patient->plan_valid_to?->format('Y-m-d') }}">
                                    <small class="text-muted">Single-day range = same start and end date. Clear to leave both blank (no expiry).</small>
                                    @error('plan_valid_from') <div class="text-danger small">{{ $message }}</div> @enderror
                                    @error('plan_valid_to') <div class="text-danger small">{{ $message }}</div> @enderror
                                </div>
                            @endif
                        </div>
                        <div class="pt-4">
                            <button type="submit" class="btn btn-primary me-sm-2 me-1">Submit</button>
                            <a href="{{ route('app.patients.index') }}" class="btn btn-label-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const range = document.getElementById('plan_validity_range');
    if (!range || typeof jQuery === 'undefined') return;

    const from = document.getElementById('plan_valid_from');
    const to   = document.getElementById('plan_valid_to');
    const fmt  = 'DD MMM YYYY';
    const placeholder = range.getAttribute('placeholder') || '';

    range.readOnly = false; // autoUpdateInput:false needs a writable display field

    const picker = jQuery(range).daterangepicker({
        autoUpdateInput: false,
        autoApply: true,
        opens: 'left',
        showDropdowns: true,
        drops: 'down',
        ranges: {
            'Today only':       [moment(), moment()],
            'This Month':       [moment().startOf('month'), moment().endOf('month')],
            'This Year':        [moment().startOf('year'), moment().endOf('year')],
            'Next 12 Months':   [moment(), moment().add(1, 'year').subtract(1, 'days')],
        },
        locale: { format: fmt, cancelLabel: 'Clear', separator: ' \u2013 ' },
    });

    function sync() {
        const api = jQuery(range).data('daterangepicker');
        if (api && api.startDate && api.endDate) {
            from.value = api.startDate.format('YYYY-MM-DD');
            to.value   = api.endDate.format('YYYY-MM-DD');
            range.value = api.startDate.format(fmt) + ' \u2013 ' + api.endDate.format(fmt);
        }
    }

    jQuery(range)
        .on('show.daterangepicker', function () { range.placeholder = ''; })
        .on('hide.daterangepicker', function () { if (!range.value) range.placeholder = placeholder; })
        .on('apply.daterangepicker', function () { sync(); })
        .on('cancel.daterangepicker', function () {
            const api = jQuery(this).data('daterangepicker');
            if (api) { api.startDate = null; api.endDate = null; }
            from.value = '';
            to.value = '';
            jQuery(this).val('');
            this.placeholder = placeholder;
        });

    if (from.value && to.value) {
        picker.data('daterangepicker').setStartDate(moment(from.value, 'YYYY-MM-DD'));
        picker.data('daterangepicker').setEndDate(moment(to.value, 'YYYY-MM-DD'));
        range.value = moment(from.value, 'YYYY-MM-DD').format(fmt) + ' \u2013 ' + moment(to.value, 'YYYY-MM-DD').format(fmt);
    }
})();
</script>
@endpush
