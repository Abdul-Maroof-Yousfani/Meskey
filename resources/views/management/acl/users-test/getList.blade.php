{{-- ===== MOBILE: cards (wahi $users) - mobile-ui.css section 6 ===== --}}
<div class="tkc-list">
    @forelse ($users as $user)
        @include('management.acl.users-test.partials.mobile-card', ['user' => $user])
    @empty
        <div class="tkc-empty">
            <i class="ft-inbox"></i>
            No users found
        </div>
    @endforelse
</div>

{{-- ===== DESKTOP: table (mobile par chhupa; pagination dono par) ===== --}}
@php
    // One query each for location / arrival names (was one query per row item)
    $utLocIds = [];
    $utArrIds = [];
    foreach ($users as $u) {
        foreach ($u->companies as $comp) {
            $utLocIds = array_merge($utLocIds, json_decode($comp->pivot->locations, true) ?? []);
            $utArrIds = array_merge($utArrIds, json_decode($comp->pivot->arrival_locations, true) ?? []);
        }
    }
    $utLocations = \App\Models\Master\CompanyLocation::whereIn('id', array_unique($utLocIds))->pluck('name', 'id');
    $utArrivals = \App\Models\Master\ArrivalLocation::whereIn('id', array_unique($utArrIds))->get(['id', 'name', 'company_location_id'])->keyBy('id');
    $utShowCompanies = !empty(getUserAllCompanies(auth()->user()->id));
@endphp
<div class="tk-table-wrap">
<table class="table m-0 ut-table">
    <thead>
        <tr>
            <th>User</th>
            <th>Parent</th>
            <th class="text-center">PO Approval</th>
            <th>Role</th>
            <th>Companies</th>
            <th>Locations</th>
            <th>COA</th>
            <th class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @if (count($users) != 0)
            @foreach ($users as $key => $user)
                @php
                    $utInitials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)
                        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                    // Location => its arrival names, for every assigned company
                    $utLocMap = [];
                    foreach ($user->companies as $comp) {
                        $arrIds = json_decode($comp->pivot->arrival_locations, true) ?? [];
                        foreach (json_decode($comp->pivot->locations, true) ?? [] as $locId) {
                            $utLocMap[$locId] = $utLocMap[$locId] ?? [];
                            foreach ($arrIds as $arrId) {
                                $arr = $utArrivals->get($arrId);
                                if ($arr && (string) $arr->company_location_id === (string) $locId) {
                                    $utLocMap[$locId][] = $arr->name;
                                }
                            }
                        }
                    }
                @endphp
                <tr>
                    <td>
                        <div class="ut-user">
                            <span class="ut-avatar">{{ $utInitials ?: '?' }}</span>
                            <div class="ut-user-text">
                                <div class="ut-user-name">{{ $user->name }}</div>
                                <div class="ut-user-handle">{{ '@' . $user->username }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        @if ($user->parent)
                            <span class="ut-muted-strong">{{ $user->parent->name }}</span>
                        @else
                            <span class="text-muted">--</span>
                        @endif
                    </td>
                    <td class="text-center">
                        @if ($user->purchase_order_approval)
                            <span class="ut-pill ut-pill-on"><i class="ft-check"></i> Enabled</span>
                        @else
                            <span class="ut-pill ut-pill-off">Disabled</span>
                        @endif
                    </td>
                    <td>
                        <div class="ut-chips">
                            @forelse ($user->getRoleNames() as $v)
                                <span class="ut-chip ut-chip-role">{{ $v }}</span>
                            @empty
                                <span class="text-muted">--</span>
                            @endforelse
                        </div>
                    </td>
                    <td>
                        <div class="ut-chips">
                            @if ($utShowCompanies)
                                @foreach (getUserAllCompanies($user->id) as $v)
                                    <span class="ut-chip ut-chip-company"><i class="ft-briefcase"></i> {{ $v->name }}</span>
                                @endforeach
                            @endif
                        </div>
                    </td>
                    <td>
                        @if (empty($utLocMap))
                            <span class="text-muted">N/A</span>
                        @else
                            <div class="ut-locs">
                                @foreach ($utLocMap as $locId => $arrNames)
                                    <div class="ut-loc">
                                        <div class="ut-loc-name"><i class="ft-map-pin"></i> {{ $utLocations[$locId] ?? 'Location N/A' }}</div>
                                        @if (!empty($arrNames))
                                            <div class="ut-loc-arrivals">
                                                @foreach ($arrNames as $arrName)
                                                    <span class="ut-mini">{{ $arrName }}</span>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="ut-loc-empty">No arrival locations</div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td>
                        @if ($user->account)
                            <div class="ut-coa">
                                <code>{{ $user->account->unique_no ?? '--' }}</code>
                                @if ($user->account->status !== 'active')
                                    <span class="ut-pill ut-pill-warn">Inactive</span>
                                @endif
                            </div>
                            @if ($user->account->hierarchy_path)
                                <div class="ut-coa-name" title="{{ $user->account->name }}">{{ \Illuminate\Support\Str::limit($user->account->name, 22) }}</div>
                            @endif
                        @else
                            <span class="text-muted">--</span>
                        @endif
                    </td>
                    <td class="text-center">
                        <div class="ut-actions">
                            @canAccess('user-list')
                            <a onclick="openModal(this,'{{ route('users-test.audit-logs', $user->id) }}','Audit Logs: User {{ $user->name }} ({{ $user->username }})', false, '55%')"
                                class="ut-act ut-act-info" title="Audit Logs">
                                <i class="fa fa-history"></i>
                            </a>
                            @endcanAccess

                            @canAccess('user-edit')
                            <a href="{{ route('users-test.edit', $user->id) }}" class="ut-act ut-act-primary" title="Edit">
                                <i class="ft-edit-2"></i>
                            </a>
                            @endcanAccess

                            @canAccess('user-delete')
                            <a onclick="deletemodal('{{ route('users-test.destroy', $user->id) }}','{{ route('get.users.test') }}')"
                                class="ut-act ut-act-danger" title="Delete">
                                <i class="ft-trash-2"></i>
                            </a>
                            @endcanAccess
                        </div>
                    </td>
                </tr>
            @endforeach
        @else
            <tr>
                <td colspan="8" class="text-center py-5">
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
                        <p class="text-muted mt-3">No users found</p>
                    </div>
                </td>
            </tr>
        @endif
    </tbody>
</table>
</div>
{{-- <div id="paginationLinks">
    {{ $roles->links() }}
</div> --}}



<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        <div id="">
            {{ $users->links() }}
        </div>
    </div>
</div>
