@extends('management.layouts.master')
@section('title')
    Users
@endsection

@section('content')
    @include('management.acl.users-test.partials.styles')

    @php
        $utCompanyCount = $user->companies ? $user->companies->count() : 0;
    @endphp

    <div class="content-wrapper">
        {{-- tkf-page: mobile form UI (mobile-ui.css section 7 + 22). Desktop same. --}}
        <section id="extended" class="tkf-page ut-edit">

            <div class="row w-100 mx-auto ut-edit-head">
                {{-- back button: sirf mobile header par (desktop par CSS se chhupa) --}}
                <a href="{{ route('users-test.index') }}" class="mph-back" aria-label="Back" title="Back">
                    <i class="ft-arrow-left"></i>
                </a>

                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6">
                    <div class="ut-crumb hide-mobile">
                        <a href="{{ route('users-test.index') }}"><i class="ft-users"></i> Users</a>
                        <i class="ft-chevron-right"></i> <span>Edit User</span>
                    </div>
                    <h2 class="page-title">Edit User - {{ ucfirst($user->name) }}<small
                            class="text-black-50">({{ $user->username }})</small> </h2>
                </div>
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 text-right">
                    @canAccess('user-list')
                    <button type="button" class="btn btn-outline-info ut-btn position-relative"
                        onclick="openModal(this,'{{ route('users-test.audit-logs', $user->id) }}','Audit Logs: User {{ $user->name }} ({{ $user->username }})', false, '55%')"
                        title="Audit Logs">
                        <i class="fa fa-history mr-1"></i> Audit Logs
                    </button>
                    @endcanAccess
                </div>
            </div>

            <div class="row justify-content-center mt-3">
                <div class="col-12">
                    <div class="card p-4 ut-card">
                        <div class="card-header"></div>
                        <div class="card-content">
                            <div class="card-body table-responsive" id="filteredData"></div>
                            {!! Form::model($user, [
                                'route' => ['users-test.update', $user->id],
                                'method' => 'PUT',
                                'id' => 'ajaxSubmit',
                            ]) !!}
                            <input type="hidden" id="url" value="{{ route('users-test.edit', $user->id) }}" />

                            <div class="row">
                                {{-- Profile side --}}
                                <div class="col-12 col-md-4">
                                    <div class="ut-profile">
                                        <div class="avatar-upload">
                                            <div class="avatar-edit">
                                                <input type='file' id="imageUpload" name="profile_image"
                                                    accept=".png, .jpg, .jpeg" />
                                                <label for="imageUpload" title="Change photo">
                                                    <i class="ft-camera"></i>
                                                </label>
                                            </div>
                                            <div class="avatar-preview">
                                                <div id="imagePreview"
                                                    style="background-image: url('{{ image_path($user->profile_image ?? '') }}');">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="ut-profile-name">{{ $user->name }}</div>
                                        <div class="ut-profile-handle">{{ '@' . $user->username }}</div>
                                        <div class="ut-profile-tags">
                                            <span class="ut-pill {{ $user->user_type === 'super-admin' ? 'ut-pill-warn' : 'ut-pill-info' }}">
                                                <i class="ft-shield"></i> {{ $user->user_type === 'super-admin' ? 'Super Admin' : 'User' }}
                                            </span>
                                            <span class="ut-pill {{ $user->purchase_order_approval ? 'ut-pill-on' : 'ut-pill-off' }}">
                                                PO Approval {{ $user->purchase_order_approval ? 'On' : 'Off' }}
                                            </span>
                                        </div>
                                        <div class="ut-profile-stats hide-mobile">
                                            <div>
                                                <span class="ut-stat-val">{{ $utCompanyCount }}</span>
                                                <span class="ut-stat-label">Companies</span>
                                            </div>
                                            <div>
                                                <span class="ut-stat-val">{{ $user->account?->unique_no ?? '--' }}</span>
                                                <span class="ut-stat-label">COA Code</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Form side --}}
                                <div class="col-12 col-md-8">
                                    <div class="ut-sec">
                                        <div class="ut-sec-title"><i class="ft-user"></i> Basic Information</div>
                                        <div class="row">
                                            <div class="col-12 col-md-6">
                                                <div class="form-group">
                                                    <label>Name:</label>
                                                    {!! Form::text('name', null, [
                                                        'placeholder' => 'Name',
                                                        'class' => 'form-control',
                                                        'id' => 'name',
                                                    ]) !!}
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <div class="form-group">
                                                    <label>Username:</label>
                                                    {!! Form::text('username', null, [
                                                        'placeholder' => 'Username',
                                                        'class' => 'form-control',
                                                        'id' => 'username',
                                                    ]) !!}
                                                    <small id="username-help" class="form-text text-muted">Will be generated
                                                        automatically from name</small>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <div class="form-group">
                                                    <label>Email:</label>
                                                    {!! Form::text('email', null, [
                                                        'placeholder' => 'Email',
                                                        'class' => 'form-control',
                                                        'id' => 'email',
                                                    ]) !!}
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="ut-sec">
                                        <div class="ut-sec-title"><i class="ft-lock"></i> Password
                                            <span class="ut-sec-hint">Leave blank to keep the current password</span>
                                        </div>
                                        <div class="row">
                                            <div class="col-12 col-md-6">
                                                <div class="form-group">
                                                    <label>Password:</label>
                                                    {!! Form::password('password', ['placeholder' => 'Leave blank to keep current', 'class' => 'form-control']) !!}
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <div class="form-group">
                                                    <label>Confirm Password:</label>
                                                    {!! Form::password('password_confirmation', ['placeholder' => 'Confirm Password', 'class' => 'form-control']) !!}
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="ut-sec">
                                        <div class="ut-sec-title"><i class="ft-shield"></i> Access</div>
                                        <div class="row">
                                            <div class="col-12 col-md-6">
                                                <div class="form-group">
                                                    <label>User Type:</label>
                                                    <input type="hidden" name="user_type" value="{{ $user->user_type }}"
                                                        class="form-control">
                                                    <select name="user_type_d" disabled id="user_type" class="form-control">
                                                        <option value="user"
                                                            {{ $user->user_type === 'user' ? 'selected' : '' }}>
                                                            User
                                                        </option>
                                                        <option value="super-admin"
                                                            {{ $user->user_type === 'super-admin' ? 'selected' : '' }}>Super
                                                            Admin
                                                        </option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="col-12 col-md-6">
                                                <div class="form-group">
                                                    <label>Parent User (Optional):</label>
                                                    <select name="parent_user_id" id="parent_user_id" class="form-control">
                                                        <option value="">Select Parent User</option>
                                                        @foreach ($users as $parentUser)
                                                            @if ($parentUser->id != $user->id)
                                                                <option value="{{ $parentUser->id }}"
                                                                    {{ $user->parent_user_id == $parentUser->id ? 'selected' : '' }}>
                                                                    {{ $parentUser->name }} ({{ $parentUser->username }})
                                                                </option>
                                                            @endif
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="ut-sec mb-0">
                                        <div class="ut-sec-title"><i class="ft-git-merge"></i> Chart of Account</div>
                                        <div class="form-group mb-1">
                                            <div class="checkbox">
                                                <input type="checkbox" name="has_account" id="has_account"
                                                    value="1"
                                                    {{ $user->account && $user->account->status === 'active' ? 'checked' : '' }}>
                                                <label for="has_account" class="font-weight-bold text-primary"
                                                    style="cursor: pointer;">
                                                    <span>Keep account active (Parent:
                                                        {{ $parentAccount->name ?? 'Seller Commission' }}
                                                        [{{ $parentAccount->hierarchy_path ?? '2-9' }}])</span>
                                                </label>
                                            </div>
                                            <small class="text-muted d-block mt-1">
                                                Checking the checkbox will keep the account active, while unchecking it
                                                will make the account inactive.
                                            </small>
                                        </div>

                                        @if ($user->account)
                                            <div class="alert alert-light py-2 my-2 ut-coa-box">
                                                <div class="row align-items-center">
                                                    <div class="col-md-5">
                                                        <span class="ut-coa-label">Account</span>
                                                        <strong>{{ $user->account->name }}</strong>
                                                        <span
                                                            class="ut-pill {{ $user->account->status === 'active' ? 'ut-pill-on' : 'ut-pill-danger' }} ml-1">
                                                            {{ ucfirst($user->account->status) }}
                                                        </span>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <span class="ut-coa-label">Code</span>
                                                        <code>{{ $user->account->unique_no }}</code>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <span class="ut-coa-label">Hierarchy Path</span>
                                                        <code>{{ $user->account->hierarchy_path }}</code>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="row bottom-button-bar mt-4">
                                <div class="col-12 text-right">
                                    <button
                                        onclick="openModal(this,'{{ route('users-test.assign', $user->id) }}','Assign Company')"
                                        type="button" class="btn btn-outline-primary position-relative ut-btn">
                                        <i class="ft-briefcase mr-1"></i> Assign Companies
                                    </button>
                                    <button type="submit" class="btn btn-primary submitbutton ut-btn"><i class="ft-check mr-1"></i> Update Info</button>
                                </div>
                            </div>
                            {!! Form::close() !!}

                        </div>
                    </div>
                </div>
            </div>

            @if ($user->companies)
                @php
                    // One query each for names (was one query per item)
                    $utLocIds = [];
                    $utArrIds = [];
                    $utPlantIds = [];
                    $utRoleIds = [];
                    foreach ($user->companies as $comp) {
                        $utLocIds = array_merge($utLocIds, json_decode($comp->pivot->locations, true) ?? []);
                        $utArrIds = array_merge($utArrIds, json_decode($comp->pivot->arrival_locations, true) ?? []);
                        $utPlantIds = array_merge($utPlantIds, json_decode($comp->pivot->plants ?? '[]', true) ?? []);
                        $utRoleIds[] = $comp->pivot->role_id;
                    }
                    $utLocations = \App\Models\Master\CompanyLocation::whereIn('id', array_unique($utLocIds))->pluck('name', 'id');
                    $utArrivals = \App\Models\Master\ArrivalLocation::whereIn('id', array_unique($utArrIds))->get(['id', 'name', 'company_location_id'])->keyBy('id');
                    $utPlants = \App\Models\Master\Plant::whereIn('id', array_unique($utPlantIds))->pluck('name', 'id');
                    $utRoles = \Spatie\Permission\Models\Role::whereIn('id', array_unique(array_filter($utRoleIds)))->get()->keyBy('id');
                @endphp
                <div class="row mt-5 ut-assigned">
                    <div class="col-md-12">

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="fw-bold mb-0">Assigned Companies & Locations
                                <span class="ut-count hide-mobile">{{ $utCompanyCount }}</span>
                            </h4>
                        </div>

                        <div class="card shadow-sm border-0 ut-card">
                            <div class="card-body p-0">

                                <table class="table table-hover mb-0 ut-table">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Company</th>
                                            <th>Locations & Arrivals</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        @forelse ($user->companies as $comp)
                                            @php
                                                $pivot = $comp->pivot;
                                                $savedLocations = json_decode($pivot->locations, true) ?? [];
                                                $flatArrivalList = json_decode($pivot->arrival_locations, true) ?? [];

                                                // Flat arrival list -> location wise names
                                                $savedArrivals = [];
                                                foreach ($flatArrivalList as $arrId) {
                                                    $arr = $utArrivals->get($arrId);
                                                    if ($arr && $arr->company_location_id) {
                                                        $savedArrivals[$arr->company_location_id][] = $arr->name;
                                                    }
                                                }

                                                $role = $utRoles->get($pivot->role_id);
                                                $assignedPlantNames = collect(json_decode($pivot->plants ?? '[]', true) ?? [])
                                                    ->map(fn ($id) => $utPlants[$id] ?? null)->filter()->sort()->values();
                                            @endphp

                                            {{-- tkc: mobile par ye row card banti hai (3-dots sheet ke liye) --}}
                                            <tr class="tkc">
                                                <!-- Company -->
                                                <td class="align-middle">
                                                    <div class="ut-company">
                                                        <span class="ut-company-ic"><i class="ft-briefcase"></i></span>
                                                        <div>
                                                            <strong>{{ $comp->name }}</strong>
                                                            <div class="ut-company-meta">{{ count($savedLocations) }} {{ \Illuminate\Support\Str::plural('location', count($savedLocations)) }}</div>
                                                        </div>
                                                    </div>
                                                </td>

                                                <!-- Locations + Arrivals -->
                                                <td class="align-middle">
                                                    <div class="ut-locs ut-locs-wide">
                                                        @if (count($savedLocations))
                                                            @foreach ($savedLocations as $locId)
                                                                @php $arrivalList = $savedArrivals[$locId] ?? []; @endphp
                                                                <div class="ut-loc">
                                                                    <div class="ut-loc-name"><i class="ft-map-pin"></i> {{ $utLocations[$locId] ?? 'Location N/A' }}</div>
                                                                    @if (count($arrivalList))
                                                                        <div class="ut-loc-arrivals">
                                                                            @foreach ($arrivalList as $arrName)
                                                                                <span class="ut-mini">{{ $arrName }}</span>
                                                                            @endforeach
                                                                        </div>
                                                                    @else
                                                                        <div class="ut-loc-empty">No arrival locations</div>
                                                                    @endif
                                                                </div>
                                                            @endforeach
                                                        @else
                                                            <span class="text-muted">No Locations Assigned</span>
                                                        @endif

                                                        <div class="ut-plants">
                                                            <span class="ut-plants-label"><i class="ft-layers"></i> Plants</span>
                                                            @forelse ($assignedPlantNames as $plantName)
                                                                <span class="ut-mini ut-mini-plant">{{ $plantName }}</span>
                                                            @empty
                                                                <span class="text-muted small">No Plants Assigned</span>
                                                            @endforelse
                                                        </div>
                                                    </div>
                                                </td>

                                                <!-- Actions -->
                                                <td class="text-center align-middle">
                                                    <span class="hide-mobile ut-actions">
                                                    @canAccess('user-list')
                                                    <a onclick="openModal(this,'{{ route('users-test.company-audit-logs', ['userId' => $user->id, 'companyId' => $comp->id]) }}','Audit Logs: {{ $comp->name }}', false, '55%')"
                                                        class="ut-act ut-act-info"
                                                        title="Audit Logs: {{ $comp->name }}">
                                                        <i class="fa fa-history"></i>
                                                    </a>
                                                    @endcanAccess

                                                    @canAccess('company-edit')
                                                    <a onclick="openModal(this,'{{ route('users-test.edit-assign', ['userId' => $user->id, 'companyId' => $comp->id, 'roleId' => $role->id]) }}','Edit Company')"
                                                        class="ut-act ut-act-primary" title="Edit Company">
                                                        <i class="ft-edit-2"></i>
                                                    </a>
                                                    @endcanAccess

                                                    @canAccess('company-delete')
                                                    <a onclick="deletemodal(
                                                            '{{ route('users-test.delete-assign', ['userId' => $user->id, 'companyId' => $comp->id, 'roleId' => $role->id]) }}',
                                                            '{{ route('get.users.test') }}'
                                                        )"
                                                        class="ut-act ut-act-danger" title="Remove Company">
                                                        <i class="ft-trash-2"></i>
                                                    </a>
                                                    @endcanAccess
                                                    </span>

                                                    {{-- mobile: saare actions 3-dots sheet me (mobile-card-sheet.js) --}}
                                                    <button type="button" class="tkc-more show-mobile" aria-label="Actions"
                                                        title="Actions" data-title="{{ $comp->name }}">
                                                        <i class="ft-more-horizontal"></i>
                                                    </button>
                                                    <template class="tkc-extra">
                                                        @canAccess('company-edit')
                                                        <a href="javascript:;" class="tkc-sheet-item"
                                                            onclick="openModal(this,'{{ route('users-test.edit-assign', ['userId' => $user->id, 'companyId' => $comp->id, 'roleId' => $role->id]) }}','Edit Company')">
                                                            <i class="ft-edit"></i><span>Edit</span>
                                                        </a>
                                                        @endcanAccess
                                                        @canAccess('user-list')
                                                        <a href="javascript:;" class="tkc-sheet-item"
                                                            onclick="openModal(this,'{{ route('users-test.company-audit-logs', ['userId' => $user->id, 'companyId' => $comp->id]) }}','Audit Logs: {{ $comp->name }}', false, '55%')">
                                                            <i class="fa fa-history"></i><span>Audit Logs</span>
                                                        </a>
                                                        @endcanAccess
                                                        @canAccess('company-delete')
                                                        <a href="javascript:;" class="tkc-sheet-item is-danger"
                                                            onclick="deletemodal('{{ route('users-test.delete-assign', ['userId' => $user->id, 'companyId' => $comp->id, 'roleId' => $role->id]) }}','{{ route('get.users.test') }}')">
                                                            <i class="ft-trash-2"></i><span>Delete</span>
                                                        </a>
                                                        @endcanAccess
                                                    </template>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" class="text-center py-5">
                                                    <div class="my-5">
                                                        <svg width="64" height="41" viewBox="0 0 64 41" xmlns="http://www.w3.org/2000/svg">
                                                            <g transform="translate(0 1)" fill="none" fill-rule="evenodd">
                                                                <ellipse fill="#f5f5f5" cx="32" cy="33" rx="32" ry="7"></ellipse>
                                                                <g fill-rule="nonzero" stroke="#d9d9d9">
                                                                    <path d="M55 12.76L44.854 1.258C44.367.474 43.656 0 42.907 0H21.093c-.749 0-1.46.474-1.947 1.257L9 12.761V22h46v-9.24z"></path>
                                                                    <path d="M41.613 15.931c0-1.605.994-2.93 2.227-2.931H55v18.137C55 33.26 53.68 35 52.05 35h-40.1C10.32 35 9 33.259 9 31.137V13h11.16c1.233 0 2.227 1.323 2.227 2.928v.022c0 1.605 1.005 2.901 2.237 2.901h14.752c1.232 0 2.237-1.308 2.237-2.913v-.007z" fill="#fafafa"></path>
                                                                </g>
                                                            </g>
                                                        </svg>
                                                        <p class="text-muted mt-3">No companies assigned</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforelse

                                    </tbody>

                                </table>

                            </div>
                        </div>

                    </div>
                </div>
            @endif

        </section>

    </div>
@endsection


@section('script')
    <script>
        $(document).ready(function() {
            // Username generation and validation
            $('#name').on('keyup', function() {
                const name = $(this).val().trim();
                const username = name.toLowerCase().replace(/\s+/g, '').replace(/[^a-z0-9-]/g, '');
                $('#username').val(username);
                checkUsernameAvailability(username);
            });

            $('#username').on('keyup', function() {
                checkUsernameAvailability($(this).val());
            });

            function checkUsernameAvailability(username) {
                if (username) {
                    $.get('/acl/check-username', {
                        username: username,
                        user_id: {{ $user->id ?? 'null' }}
                    }, function(data) {
                        if (data.available) {
                            $('#username').removeClass('is-invalid').addClass('is-valid');
                            $('#username-help').text('Username is available').removeClass('text-danger')
                                .addClass('text-success');
                        } else {
                            $('#username').removeClass('is-valid').addClass('is-invalid');
                            $('#username-help').text('Username is not available').removeClass(
                                'text-success').addClass('text-danger');
                        }
                    });
                }
            }

            // Card management functions
            function toggleRemoveButton() {
                if ($('#card-container .clonecard').length === 1) {
                    $('#card-container .clonecard .remove-card').hide();
                } else {
                    $('#card-container .clonecard .remove-card').show();
                }
            }

            toggleRemoveButton();

            $('body').on('click', '.add-more', function() {
                var newCard = $('#card-container .original-card').clone();
                newCard.removeClass('original-card');
                newCard.find('select').val('');
                $('#card-container').append(newCard);
                toggleRemoveButton();
            });

            $(document).on('click', '.remove-card', function() {
                if ($('#card-container .clonecard').length > 1) {
                    $(this).closest('.clonecard').remove();
                    toggleRemoveButton();
                }
            });
        });
    </script>
@endsection
