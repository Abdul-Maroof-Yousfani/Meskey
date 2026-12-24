<div class="header-navbar navbar-expand-sm navbar navbar-horizontal navbar-fixed navbar-light navbar-shadow menu-border navbar-brand-center"
    role="navigation" data-menu="menu-wrapper">
    <div class="navbar-container main-menu-content center-layout" data-menu="menu-container">
        <ul class="navigation-main nav navbar-nav" id="main-menu-navigation" data-menu="menu-navigation">
            @php
                $menus = getMenu();
            @endphp
            @foreach ($menus as $menu)
                @canAccess($menu->permission_name)
                <li class="nav-item {{ $menu->children->isNotEmpty() ? 'dropdown' : '' }}" data-menu="dropdown">
                    <a class="dropdown-toggle nav-link d-flex align-items-center" href="javascript:;"
                        data-toggle="dropdown">
                        <i class="{{ $menu->icon }}"></i><span data-i18n="{{ $menu->name }}">{{ $menu->name }}</span>
                    </a>
                    @if ($menu->children->isNotEmpty())
                        <ul class="dropdown-menu">
                            @foreach ($menu->children as $child)
                                @canAccess($child->permission_name)
                                <li data-menu="">
                                    <a class="dropdown-item d-flex align-items-center" href="{{ url($child->route) }}"
                                        data-toggle="dropdown">
                                        <i class="ft-arrow-right submenu-icon"></i><span
                                            data-i18n="{{ $child->name }}">{{ $child->name }}</span>
                                    </a>
                                </li>
                                @endcanAccess
                            @endforeach
                        </ul>
                    @endif
                </li>
                @endcanAccess
            @endforeach

            @canAccess('dashboard')
            <li class="nav-item {{ request()->is('dashboard') ? 'active' : '' }}" data-menu="dropdown">
                <a class="dropdown-toggle nav-link   d-flex align-items-center" href="{{ url('dashboard') }}"
                    data-toggle="dropdown"><i class="ft-home"></i><span data-i18n="Dashboard">Dashboard</span></a>
            </li>
            @endcanAccess
            @canAccess('arrival')
            <li class="dropdown nav-item {{ request()->is('arrival*') ? 'active' : '' }}" data-menu="dropdown"><a
                    class="dropdown-toggle nav-link d-flex align-items-center" href="javascript:;"
                    data-toggle="dropdown"><i class="ft-truck"></i><span data-i18n="UI Kit">Arrival</span></a>
                <ul class="dropdown-menu">
                    @canAccess('arrival-ticket')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('ticket.index') }}" onclick="loadPageContent('{{ route('ticket.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span>Ticket</span></a>
                    </li>
                    @endcanAccess
                    @canAccess('arrival-initial-sampling')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('initialsampling.index') }}" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Initial
                                Sampling</span></a>
                    </li>
                    @endcanAccess
                    @canAccess('arrival-initial-re-sampling')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('initial-resampling.index') }}" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Initial
                                Re-Sampling</span></a>
                    </li>
                    @endcanAccess
                    @canAccess('arrival-purchaser-approval')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('sampling-monitoring.index') }}" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Purchaser's
                                Approval</span></a>
                    </li>
                    @endcanAccess
                    @canAccess('arrival-location-transfer')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('location-transfer.index') }}" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Location
                                Transfer</span></a>
                    </li>
                    @endcanAccess
                    @canAccess('arrival-first-weighbridge')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('first-weighbridge.index') }}" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>First
                                Weighbridge</span></a>
                    </li>
                    @endcanAccess
                    @canAccess('arrival-request-for-inner-sampling')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('inner-sampling-request.index') }}" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Request For Inner
                                Sampling</span></a>
                    </li>
                    @endcanAccess
                    @canAccess('arrival-inner-sampling')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('inner-sampling.index') }}" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Inner
                                Sampling</span></a>
                    </li>
                    @endcanAccess
                    @canAccess('arrival-inner-re-sampling')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('inner-resampling.index') }}" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Inner
                                Re-Sampling</span></a>
                    </li>
                    @endcanAccess
                    @canAccess('arrival-half-full-approved')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('arrival-approve.index') }}" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Half/Full
                                Approved</span></a>
                    </li>
                    @endcanAccess
                    @canAccess('arrival-second-weighbridge')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('second-weighbridge.index') }}" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Second
                                Weighbridge</span></a>
                    </li>
                    @endcanAccess
                    @canAccess('arrival-freight-management')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('freight.index') }}" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Freight
                                Management</span></a>
                    </li>
                    @endcanAccess
                    @canAccess('arrival-slip')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('arrival-slip.index') }}" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Arrival Slip
                            </span></a>
                    </li>
                    @endcanAccess
                    @canAccess('arrival-slip')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('raw-material.gate-buy.payment-request.index') }}" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Generate Bill
                                (Gate-Buy)
                            </span></a>
                    </li>
                    @endcanAccess
                </ul>
            </li>
            @endcanAccess
            @canAccess('procurement-raw-material')
            <li class="dropdown nav-item {{ request()->is('procurement/raw-material*') ? 'active' : '' }}"
                data-menu="dropdown"><a class="dropdown-toggle nav-link d-flex align-items-center" href="javascript:;"
                    data-toggle="dropdown"><i class="ft-book"></i><span data-i18n="UI Kit">Purchase
                        Contract</span></a>
                <ul class="dropdown-menu">
                    @canAccess('procurement-raw-purchase-order')

                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('raw-material.purchase-order.index') }}" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Purchase Order
                            </span></a>
                    </li>

                    @endcanAccess

                    @canAccess("procurement-gate-buying")
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('raw-material.gate-buying.index') }}" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Gate Buying
                            </span></a>
                    </li>
                    @endcanAccess

                    @canAccess("thadda-purchase-process")
                    <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu"><a
                            class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Bootstrap Tables">Purchase Sampling</span></a>
                        <ul class="dropdown-menu">
                            @canAccess("procurement-purchase-sampling-request")
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('raw-material.purchase-sampling-request.index') }}"
                                    onclick="loadPageContent('{{ route('raw-material.purchase-sampling-request.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Qc Request</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess("procurement-purchase-sampling")
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('raw-material.purchase-sampling.index') }}"
                                    onclick="loadPageContent('{{ route('raw-material.purchase-sampling.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Purchase Sampling/QC</span>
                                </a>
                            </li>
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('raw-material.purchase-resampling.index') }}"
                                    onclick="loadPageContent('{{ route('raw-material.purchase-resampling.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Purchase Re-Sampling/QC</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('thadda-purchaser-approval')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('raw-material.sampling-monitoring.index') }}"
                                    onclick="loadPageContent('{{ route('raw-material.sampling-monitoring.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Purchaser's Approval</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('procurement-raw-material-loading')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('raw-material.freight.index') }}"
                                    onclick="loadPageContent('{{ route('raw-material.freight.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Loading Management</span>
                                </a>
                            </li>
                            @endcanAccess

                        </ul>
                    </li>
                    @endcanAccess



                    @canAccess('procurement-raw-material-payment-management')
                    <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu"><a
                            class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Bootstrap Tables">Payment Management</span></a>
                        <ul class="dropdown-menu">
                            @canAccess('p-r-m-advance-payment-request')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('raw-material.advance-payment-request.index') }}"
                                    onclick="loadPageContent('{{ route('raw-material.advance-payment-request.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Advance Payment Request</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('p-r-m-payment-request-thadda')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('raw-material.payment-request.index') }}"
                                    onclick="loadPageContent('{{ route('raw-material.payment-request.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Payment Request (Thadda)</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('p-r-m-payment-request-pohouch')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('raw-material.ticket.payment-request.index') }}"
                                    onclick="loadPageContent('{{ route('raw-material.ticket.payment-request.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Payment Request (Pohouch)</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('p-r-m-freight-payment-request')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('raw-material.freight-request.index') }}"
                                    onclick="loadPageContent('{{ route('raw-material.freight-request.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Freight Payment Request</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('p-r-m-payment-request-approvals')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('raw-material.payment-request-approval.index') }}"
                                    onclick="loadPageContent('{{ route('raw-material.payment-request-approval.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Payment Request Approval's</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('stock-in-transit-vehicles')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('raw-material.sit-vehicle.index') }}"
                                    onclick="loadPageContent('{{ route('raw-material.sit-vehicle.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Stock in Transit Vehicles</span>
                                </a>
                            </li>
                            @endcanAccess
                        </ul>
                    </li>
                    @endcanAccess
                    @canAccess('contract-linking')
                    <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu"><a
                            class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Bootstrap Tables">Contract Linking</span></a>
                        <ul class="dropdown-menu">
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('raw-material.ticket-contracts.index') }}"
                                    onclick="loadPageContent('{{ route('raw-material.ticket-contracts.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Pending Tickets</span>
                                </a>
                            </li>
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('raw-material.verified-contracts.index') }}"
                                    onclick="loadPageContent('{{ route('raw-material.verified-contracts.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Verified Tickets</span>
                                </a>
                            </li>
                        </ul>
                    </li>
                    @endcanAccess
                    @canAccess('procurement-raw-material-inicative-price')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('indicative-prices.index') }}" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Indicative Prices
                            </span></a>
                    </li>
                    @endcanAccess
                </ul>
            </li>
            @endcanAccess
            @canAccess('procurement-store')
            <li class="dropdown nav-item {{ request()->is('procurement/store*') ? 'active' : '' }}"
                data-menu="dropdown"><a class="dropdown-toggle nav-link d-flex align-items-center" href="javascript:;"
                    data-toggle="dropdown"><i class="ft-book"></i><span data-i18n="UI Kit">Store
                        Management</span></a>
                <ul class="dropdown-menu">
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('store.purchase-request.index') }}" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Purchase Request
                            </span></a>
                    </li>
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('store.purchase-quotation.comparison-list') }}" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span data-i18n="Bootstrap Tables">Purchase
                                Quotation
                            </span></a>
                        {{-- <ul class="dropdown-menu">
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('store.purchase-quotation.index') }}"
                                    onclick="loadPageContent('{{ route('store.purchase-quotation.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">List</span>
                                </a>
                            </li>
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('store.purchase-quotation.comparison-list') }}"
                                    onclick="loadPageContent('{{ route('store.purchase-quotation.comparison-list') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">comparison</span>
                                </a>
                            </li>
                        </ul> --}}
                    </li>
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('store.purchase-order.index') }}"
                            onclick="loadPageContent('{{ route('store.purchase-order.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Purchase Order</span>
                        </a>
                    </li>
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('store.purchase-order-receiving.index') }}"
                            onclick="loadPageContent('{{ route('store.purchase-order-receiving.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Goods Received Note</span>
                        </a>
                    </li>

                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('store.purchase-qc.index') }}"
                            onclick="loadPageContent('{{ route('store.purchase-qc.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Purchase QC</span>
                        </a>
                    </li>

                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('store.qc.get') }}" onclick="loadPageContent('{{ route('store.qc.get') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Purchase Approval</span>
                        </a>
                    </li>

                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('store.rejection-return.index') }}"
                            onclick="loadPageContent('{{ route('store.rejection-return.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Rejection Return</span>
                        </a>
                    </li>


                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('store.purchase-bill.index') }}"
                            onclick="loadPageContent('{{ route('store.purchase-order-receiving.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Purchase Bill</span>
                        </a>
                    </li>

                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('store.debit-note.index') }}"
                            onclick="loadPageContent('{{ route('store.debit-note.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Debit Note</span>
                        </a>

                        {{--
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('store.debit-note.index') }}"
                            onclick="loadPageContent('{{ route('store.debit-note.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Replacement</span>
                        </a>
                    </li> --}}

                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('store.purchase-return.index') }}"
                            onclick="loadPageContent('{{ route('store.purchase-return.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Purchase Return</span>
                        </a>
                    </li>

                    @canAccess('store-bag-issuance')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('store.bag-issuance.index') }}"
                            onclick="loadPageContent('{{ route('store.bag-issuance.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Bag Issuance</span>
                        </a>
                    </li>
                    @endcanAccess


                </ul>
            </li>
            @endcanAccess
            @canAccess('production')
            <li class="dropdown nav-item {{ request()->is('production*') ? 'active' : '' }}" data-menu="dropdown"><a
                    class="dropdown-toggle nav-link d-flex align-items-center" href="javascript:;"
                    data-toggle="dropdown"><i class="ft-dollar-sign"></i><span data-i18n="Apps">Production</span></a>

                <ul class="dropdown-menu">
                    {{-- <li class="dropdown dropdown-submenu drying-submenu" data-menu="dropdown-submenu"><a
                            class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="dryingdd">Drying</span></a>
                        <ul class="dropdown-menu">
                            @canAccess('production-drying-job-order')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('production-drying-job-order.index') }}"
                                    onclick="loadPageContent('{{ route('production-drying-job-order.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Job Order</span>
                                </a>
                            </li>
                            @endcanAccess
                        </ul>
                    </li>


                    <li class="dropdown dropdown-submenu stem-par-submenu" data-menu="dropdown-submenu"><a
                            class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="dryingdd">Steaming / Parboiling </span></a>
                        <ul class="dropdown-menu">
                            @canAccess('production-job-order')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('production-steam-parboiling-job-order.create') }}"
                                    onclick="loadPageContent('{{ route('production-steam-parboiling-job-order.create') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Job Order</span>
                                </a>
                            </li>
                            @endcanAccess
                        </ul>
                    </li> --}}



                    <li class="dropdown dropdown-submenu milling-submenu" data-menu="dropdown-submenu"><a
                            class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="dryingdd">Milling</span></a>
                        <ul class="dropdown-menu">
                            @canAccess('production-job-order')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('job-order-requests.index') }}"
                                    onclick="loadPageContent('{{ route('job-order-requests.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Job Order Request</span>
                                </a>
                            </li>
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('job-orders.index') }}"
                                    onclick="loadPageContent('{{ route('job-orders.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Job Order</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('production-job-order-rm-qc')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('job-order-rm-qc.index') }}"
                                    onclick="loadPageContent('{{ route('job-order-rm-qc.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Job Order RM QC</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('production-bag-request')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('bag-requests.index') }}"
                                    onclick="loadPageContent('{{ route('bag-requests.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Bag Request</span>
                                </a>
                            </li>
                            @endcanAccess

                            <li class="dropdown dropdown-submenu production-analysis-submenu"
                                data-menu="dropdown-submenu"><a
                                    class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Bootstrap Tables">Production Analysis</span></a>
                                <ul class="dropdown-menu">
                                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                            href="{{ route('production-analysis-request.index') }}"
                                            onclick="loadPageContent('{{ route('production-analysis-request.index') }}')"
                                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                            <span data-i18n="Task Board">Analysis Request</span>
                                        </a>
                                    </li>

                                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                            href="{{ route('production-input-analysis.index') }}"
                                            onclick="loadPageContent('{{ route('production-input-analysis.index') }}')"
                                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                            <span data-i18n="Task Board">Input Analysis</span>
                                        </a>
                                    </li>

                                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                            href="{{ route('production-machine-analysis.index') }}"
                                            onclick="loadPageContent('{{ route('production-machine-analysis.index') }}')"
                                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                            <span data-i18n="Task Board">Machine Analysis</span>
                                        </a>
                                    </li>

                                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                            href="{{ route('production-output-analysis.index') }}"
                                            onclick="loadPageContent('{{ route('production-output-analysis.index') }}')"
                                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                            <span data-i18n="Task Board">Output Analysis</span>
                                        </a>
                                    </li>

                                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                            href="{{ route('production-output-alert.index') }}"
                                            onclick="loadPageContent('{{ route('production-output-alert.index') }}')"
                                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                            <span data-i18n="Task Board">Output QC Alerts</span>
                                        </a>
                                    </li>
                                </ul>
                            </li>


                            @canAccess('production-voucher')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('production-voucher.index') }}"
                                    onclick="loadPageContent('{{ route('production-voucher.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Production Voucher</span>
                                </a>
                            </li>
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('utility-report.index') }}"
                                    onclick="loadPageContent('{{ route('utility-report.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Utility Reports</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('production-quality-check')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('production-quality-check.index') }}"
                                    onclick="loadPageContent('{{ route('production-quality-check.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Production Quality Check</span>
                                </a>
                            </li>
                            @endcanAccess

                        </ul>
                    </li>


                    @canAccess('production-machine-plan-setting')
                    {{-- MPS permission, or a plant user with production-voucher-verify (their plants' plans) --}}
                    @if (\App\Services\Production\ProductionAccessService::canOpenPlans())
                        <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                href="{{ route('machine-plan-setting.index') }}"
                                onclick="loadPageContent('{{ route('machine-plan-setting.index') }}')"
                                data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                <span data-i18n="Machine Plan Setting">Machine Plan Setting</span>
                            </a>
                        </li>
                    @endif
                    @endcanAccess





                    <!-- @canAccess('production-plant-breakdown')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('plant-breakdown.index') }}"
                            onclick="loadPageContent('{{ route('plant-breakdown.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Plant Breakdown</span>
                        </a>
                    </li>
                    @endcanAccess -->

                    {{-- <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('menu.index') }}" onclick="loadPageContent('{{ route('menu.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Manage Menu</span>
                        </a>
                    </li> --}}
                </ul>
            </li>
            @endcanAccess

            @canAccess('fumigation')
            <li class="dropdown nav-item {{ request()->is('fumigation*') ? 'active' : '' }}" data-menu="dropdown"><a
                    class="dropdown-toggle nav-link d-flex align-items-center" href="javascript:;"
                    data-toggle="dropdown"><i class="ft-shield"></i><span data-i18n="Apps">Fumigation</span></a>
                <ul class="dropdown-menu">
                    @canAccess('fumigation-request')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('fumigation.request.index') }}"
                            onclick="loadPageContent('{{ route('fumigation.request.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Fumigation Request</span>
                        </a>
                    </li>
                    @endcanAccess
                    @canAccess('fumigation-work-order')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('fumigation.work-order.index') }}"
                            onclick="loadPageContent('{{ route('fumigation.work-order.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Work Order</span>
                        </a>
                    </li>
                    @endcanAccess
                    @canAccess('fumigation-exposure-time-alert')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('fumigation.exposure-alert.index') }}"
                            onclick="loadPageContent('{{ route('fumigation.exposure-alert.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Exposure Time Alert</span>
                        </a>
                    </li>
                    @endcanAccess
                </ul>
            </li>
            @endcanAccess

            @canAccess('finance')
            <li class="dropdown nav-item {{ request()->is('finance*') ? 'active' : '' }}" data-menu="dropdown"><a
                    class="dropdown-toggle nav-link d-flex align-items-center" href="javascript:;"
                    data-toggle="dropdown"><i class="ft-dollar-sign"></i><span data-i18n="Apps">Finance</span></a>
                <ul class="dropdown-menu">
                    @canAccess('finance-chart-of-account')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('account.index') }}"
                            onclick="loadPageContent('{{ route('account.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Manage Chart of Account</span>
                        </a>
                    </li>
                    @endcanAccess
                    @canAccess('forward-booking')
                    <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu"><a
                            class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Forward Booking">Forward Booking</span></a>
                        <ul class="dropdown-menu">
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('forward-booking.index') }}"
                                    onclick="loadPageContent('{{ route('forward-booking.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Booking Form">Booking Form</span>
                                </a>
                            </li>
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('forward-booking.realization.index') }}"
                                    onclick="loadPageContent('{{ route('forward-booking.realization.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Booking Realization">Booking Realization</span>
                                </a>
                            </li>
                        </ul>
                    </li>
                    @endcanAccess
                    @canAccess('payment-voucher')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('payment-voucher.index') }}"
                            onclick="loadPageContent('{{ route('payment-voucher.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Payment Vouchers</span>
                        </a>
                    </li>
                    @endcanAccess
                    @canAccess('direct-payment-voucher')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('direct.payment-voucher') }}"
                            onclick="loadPageContent('{{ route('direct.payment-voucher') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Direct Payment Vouchers</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('receipt-voucher')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('receipt-voucher.index') }}"
                            onclick="loadPageContent('{{ route('receipt-voucher.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Receipt Vouchers</span>
                        </a>
                    </li>
                    @endcanAccess
                    @canAccess('direct-receipt-voucher')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('direct.receipt-voucher') }}"
                            onclick="loadPageContent('{{ route('direct.receipt-voucher') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Direct Receipt Vouchers</span>
                        </a>
                    </li>
                    @endcanAccess
                    @canAccess('journal-voucher')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('journal-voucher.index') }}"
                            onclick="loadPageContent('{{ route('journal-voucher.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Journal Vouchers</span>
                        </a>
                    </li>
                    @endcanAccess
                    @canAccess('finance-loan')
                    <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu"><a
                            class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Loan">Loan</span></a>
                        <ul class="dropdown-menu">
                            <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu"><a
                                    class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Setup">Setup</span></a>
                                <ul class="dropdown-menu">
                                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                            href="{{ route('loan-type.index') }}"
                                            onclick="loadPageContent('{{ route('loan-type.index') }}')"
                                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                            <span data-i18n="Loan Types">Loan Types</span>
                                        </a>
                                    </li>
                                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                            href="{{ route('bank-loan-limit.index') }}"
                                            onclick="loadPageContent('{{ route('bank-loan-limit.index') }}')"
                                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                            <span data-i18n="Bank Loan Limit">Bank Loan Limit</span>
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('loan-request.index') }}"
                                    onclick="loadPageContent('{{ route('loan-request.index') }}')"
                                    data-toggle="dropdown"><i
                                        class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Request Letter">Request Letter</span>
                                </a>
                            </li>
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('loan-disbursement.index') }}"
                                    onclick="loadPageContent('{{ route('loan-disbursement.index') }}')"
                                    data-toggle="dropdown"><i
                                        class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Disbursement">Disbursement</span>
                                </a>
                            </li>
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('loan-repayment.index') }}"
                                    onclick="loadPageContent('{{ route('loan-repayment.index') }}')"
                                    data-toggle="dropdown"><i
                                        class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Settlement">Settlement</span>
                                </a>
                            </li>
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('loan-document.index') }}"
                                    onclick="loadPageContent('{{ route('loan-document.index') }}')"
                                    data-toggle="dropdown"><i
                                        class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="SBP Documentation">SBP Documentation</span>
                                </a>
                            </li>
                        </ul>
                    </li>
                    @endcanAccess
                    @canAccess('finance-insurance')
                    <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu"><a
                            class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Insurance">Insurance</span></a>
                        <ul class="dropdown-menu">
                            <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu"><a
                                    class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Setup">Setup</span></a>
                                <ul class="dropdown-menu">
                                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                            href="{{ route('insurance-type.index') }}"
                                            onclick="loadPageContent('{{ route('insurance-type.index') }}')"
                                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                            <span data-i18n="Insurance Types">Insurance Types</span>
                                        </a>
                                    </li>
                                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                            href="{{ route('insurance-company.index') }}"
                                            onclick="loadPageContent('{{ route('insurance-company.index') }}')"
                                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                            <span data-i18n="Insurance Companies">Insurance Companies</span>
                                        </a>
                                    </li>
                                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                            href="{{ route('insurance-asset.index') }}"
                                            onclick="loadPageContent('{{ route('insurance-asset.index') }}')"
                                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                            <span data-i18n="Asset Setup">Asset Setup</span>
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('insurance-request.index') }}"
                                    onclick="loadPageContent('{{ route('insurance-request.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Requests">Requests</span>
                                </a>
                            </li>
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('insurance-policy.index') }}"
                                    onclick="loadPageContent('{{ route('insurance-policy.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Policies">Policies</span>
                                </a>
                            </li>
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('insurance-claim.index') }}"
                                    onclick="loadPageContent('{{ route('insurance-claim.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Claims">Claims</span>
                                </a>
                            </li>
                        </ul>
                    </li>
                    @endcanAccess
                    {{-- <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('menu.index') }}" onclick="loadPageContent('{{ route('menu.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Manage Menu</span>
                        </a>
                    </li> --}}
                </ul>
            </li>
            @endcanAccess
            @canAccess('local-sales')
            <li class="dropdown nav-item {{ request()->is('sales*') ? 'active' : '' }}" data-menu="dropdown"><a
                    class="dropdown-toggle nav-link d-flex align-items-center" href="javascript:;"
                    data-toggle="dropdown"><i class="ft-dollar-sign"></i><span data-i18n="Apps">Sales</span></a>
                <ul class="dropdown-menu">

                    @php
                        $canDekh = canAccess('dekh-list');
                        $canDekhConfirmation = canAccess('dekh-confirmation-list') || canAccess('dekh-confirmation');
                    @endphp

                    @if ($canDekh && $canDekhConfirmation)
                        <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu">
                            <a class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                                data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                <span data-i18n="Task Board">Pre Sale Dekh</span>
                            </a>
                            <ul class="dropdown-menu">
                                <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                        href="{{ route('sales.pre-sale-inspection.index') }}"
                                        onclick="loadPageContent('{{ route('sales.pre-sale-inspection.index') }}')"
                                        data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                        <span data-i18n="Task Board">Pre Sale Dekh</span>
                                    </a>
                                </li>
                                <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                        href="{{ route('sales.dekh-confirmation.index') }}"
                                        onclick="loadPageContent('{{ route('sales.dekh-confirmation.index') }}')"
                                        data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                        <span data-i18n="Task Board">Dekh Confirmation</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @elseif($canDekh)
                        <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                href="{{ route('sales.pre-sale-inspection.index') }}"
                                onclick="loadPageContent('{{ route('sales.pre-sale-inspection.index') }}')"
                                data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                <span data-i18n="Task Board">Pre Sale Dekh</span>
                            </a>
                        </li>
                    @elseif($canDekhConfirmation)
                        <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                href="{{ route('sales.dekh-confirmation.index') }}"
                                onclick="loadPageContent('{{ route('sales.dekh-confirmation.index') }}')"
                                data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                <span data-i18n="Task Board">Dekh Confirmation</span>
                            </a>
                        </li>
                    @endif

                    @canAccess('sales-inquiry')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('sales.sales-inquiry.index') }}"
                            onclick="loadPageContent('{{ route('sales.sales-inquiry.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Sales Inquiry</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('sale-order')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('sales.sale-order.index') }}"
                            onclick="loadPageContent('{{ route('sales.sale-order.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Sale Orders</span>
                        </a>
                    </li>
                    @endcanAccess

                    @if(\App\Models\Sales\PaymentIntimation::canBeViewed())
                        <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                href="{{ route('sales.payment-intimation.index') }}"
                                onclick="loadPageContent('{{ route('sales.payment-intimation.index') }}')"
                                data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                <span data-i18n="Task Board">Payment Intimation</span>
                            </a>
                        </li>
                    @endif

                    @canAccess('sales-delivery-order')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('sales.delivery-order.index') }}"
                            onclick="loadPageContent('{{ route('sales.delivery-order.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Delivery Order</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('sales-loading-program')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('sales.loading-program.index') }}"
                            onclick="loadPageContent('{{ route('sales.loading-program.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Loading Program</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('sales-first-weighbridge')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('sales.first-weighbridge.index') }}"
                            onclick="loadPageContent('{{ route('sales.first-weighbridge.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">First Weighbridge</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('sales-qc')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('sales.sales-qc.index') }}"
                            onclick="loadPageContent('{{ route('sales.sales-qc.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Sales QC</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('loading-slip')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('sales.loading-slip.index') }}"
                            onclick="loadPageContent('{{ route('sales.loading-slip.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Loading Slip</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('dispatch-qc')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('sales.dispatch-qc.index') }}"
                            onclick="loadPageContent('{{ route('sales.dispatch-qc.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Dispatch QC</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('sales-second-weighbridge')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('sales.second-weighbridge.index') }}"
                            onclick="loadPageContent('{{ route('sales.second-weighbridge.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Second Weighbridge</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('sales-delivery-challan')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('sales.delivery-challan.index') }}"
                            onclick="loadPageContent('{{ route('sales.delivery-challan.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Delivery Challan</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('receiving-request')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('sales.receiving-request.index') }}"
                            onclick="loadPageContent('{{ route('sales.receiving-request.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Receiving Request</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('logistics')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('sales.logistics-bill.index') }}"
                            onclick="loadPageContent('{{ route('sales.logistics-bill.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Logistics Bill</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('sales-invoice')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('sales.sales-invoice.index') }}"
                            onclick="loadPageContent('{{ route('sales.sales-invoice.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Sales Invoice</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('sales-return')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('sales.sales-return.index') }}"
                            onclick="loadPageContent('{{ route('sales.sales-return.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Sales Return</span>
                        </a>
                    </li>
                    @endcanAccess

                    {{-- <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('menu.index') }}" onclick="loadPageContent('{{ route('menu.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Manage Menu</span>
                        </a>
                    </li> --}}
                </ul>
            </li>
            @endcanAccess

            @canAccess('logistics')
            <li class="dropdown nav-item {{ request()->is('logistics*') ? 'active' : '' }}" data-menu="dropdown"><a
                    class="dropdown-toggle nav-link d-flex align-items-center" href="javascript:;"
                    data-toggle="dropdown"><i class="ft-package"></i><span data-i18n="Apps">Logistics</span></a>
                <ul class="dropdown-menu">
                    @canAccess('logistics')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('logistics.logistics.index') }}"
                            onclick="loadPageContent('{{ route('logistics.logistics.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Logistics</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('sea-freight')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('sea-freight.index') }}"
                            onclick="loadPageContent('{{ route('sea-freight.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Sea Freight</span>
                        </a>
                    </li>
                    @endcanAccess
                </ul>
            </li>
            @endcanAccess
            {{-- @endcanAccess --}}
            @canAccess('export-sales')
            <li class="dropdown nav-item {{ request()->is('export*') ? 'active' : '' }}" data-menu="dropdown"><a
                    class="dropdown-toggle nav-link d-flex align-items-center" href="javascript:;"
                    data-toggle="dropdown"><i class="ft-arrow-up"></i><span data-i18n="UI Kit">Export</span></a>
                <ul class="dropdown-menu">

                    @canAccess("export-module")
                    <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu"><a
                            class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Bootstrap Tables">Setup</span></a>
                        <ul class="dropdown-menu">
                            @canAccess('modeofterms')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('modeofterms.index') }}"
                                    onclick="loadPageContent('{{ route('modeofterms.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Mode of Terms</span>
                                </a>
                            </li>
                            @endcanAccess

                            @canAccess('modeoftransport')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('modeoftransport.index') }}"
                                    onclick="loadPageContent('{{ route('modeoftransport.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Mode of Transports</span>
                                </a>
                            </li>
                            @endcanAccess

                            @canAccess('currency')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center" href="{{ route('currency.index') }}"
                                    onclick="loadPageContent('{{ route('currency.index') }}')" data-toggle="dropdown"><i
                                        class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Currency</span>
                                </a>
                            </li>
                            @endcanAccess

                            @canAccess('incoterm')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center" href="{{ route('incoterm.index') }}"
                                    onclick="loadPageContent('{{ route('incoterm.index') }}')" data-toggle="dropdown"><i
                                        class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Incoterm</span>
                                </a>
                            </li>
                            @endcanAccess



                            @canAccess('shipmentcompany-list')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('shipment-company.index') }}"
                                    onclick="loadPageContent('{{ route('shipment-company.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Shipment Company</span>
                                </a>
                            </li>
                            @endcanAccess

                            @canAccess('gafta-list')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center" href="{{ route('gafta.index') }}"
                                    onclick="loadPageContent('{{ route('gafta.index') }}')" data-toggle="dropdown"><i
                                        class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Gafta</span>
                                </a>
                            </li>
                            @endcanAccess

                            @canAccess('shipmentcountry-list')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('shipment-country.index') }}"
                                    onclick="loadPageContent('{{ route('shipment-country.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Shipment Country</span>
                                </a>
                            </li>
                            @endcanAccess

                            @canAccess('workingday-list')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('working-days.index') }}"
                                    onclick="loadPageContent('{{ route('working-days.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Working Days</span>
                                </a>
                            </li>
                            @endcanAccess

                            @canAccess('documentlist-list')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('document-list.index') }}"
                                    onclick="loadPageContent('{{ route('document-list.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Document List</span>
                                </a>
                            </li>
                            @endcanAccess

                        </ul>
                    </li>
                    @endcanAccess

                    @canAccess('export-quotation')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('quotation.index') }}"
                            onclick="loadPageContent('{{ route('quotation.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Quotation</span>
                        </a>
                    </li>
                    @endcanAccess


                    @canAccess('export-sauda')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('export-soda-field.index') }}"
                            onclick="loadPageContent('{{ route('export-soda-field.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Export Sauda</span>
                        </a>
                    </li>
                    @endcanAccess


                    @canAccess('export-order')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('export-order.index') }}"
                            onclick="loadPageContent('{{ route('export-order.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span data-i18n="Extended">Export
                                Order</span></a>
                    </li>
                    @endcanAccess

                    @canAccess('export-filing')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('export-filing.index') }}"
                            onclick="loadPageContent('{{ route('export-filing.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span data-i18n="Extended">Filing
                                Documents</span></a>
                    </li>
                    @endcanAccess

                    @canAccess('export-proforma')
                    <li data-menu="">
                        <a class="dropdown-item d-flex align-items-center" href="{{ route('proforma.index') }}"
                            onclick="loadPageContent('{{ route('proforma.index') }}')" data-toggle="dropdown">
                            <i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Extended">Proforma</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('export-form-e')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('export-form-e.index') }}"
                            onclick="loadPageContent('{{ route('export-form-e.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span data-i18n="Extended">Form-E</span></a>
                    </li>
                    @endcanAccess

                    @if(\App\Models\Sales\PaymentIntimation::canBeViewed(\App\Models\Sales\PaymentIntimation::TYPE_EXPORT))
                        <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                href="{{ route('export-payment-intimation.index') }}"
                                onclick="loadPageContent('{{ route('export-payment-intimation.index') }}')"
                                data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                    data-i18n="Extended">Payment Intimation</span></a>
                        </li>
                    @endif

                    @canAccess('export-delivery-order')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('export-delivery-order.index') }}"
                            onclick="loadPageContent('{{ route('export-delivery-order.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Extended">Delivery
                                Order</span></a>
                    </li>
                    @endcanAccess

                    @canAccess('export-loading-program')
                    <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu"><a
                            class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Bootstrap Tables">Loading Program</span></a>
                        <ul class="dropdown-menu">
                            @canAccess('export-loading-program-manage')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('export-loading-program.index') }}"
                                    onclick="loadPageContent('{{ route('export-loading-program.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Loading Program</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('export-loading-program-pending')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('export-loading-program-complete.index') }}"
                                    onclick="loadPageContent('{{ route('export-loading-program-complete.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Pending Loading Program</span></a>
                            </li>
                            @endcanAccess
                        </ul>
                    </li>
                    @endcanAccess

                    @canAccess('export-loading-program-qc')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('export-qc.index') }}"
                            onclick="loadPageContent('{{ route('export-qc.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span data-i18n="Extended">QC</span></a>
                    </li>
                    @endcanAccess

                    @canAccess('export-loading-program-first-weighbridge')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('export-first-weighbridge.index') }}"
                            onclick="loadPageContent('{{ route('export-first-weighbridge.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Extended">First Weighbridge</span></a>
                    </li>
                    @endcanAccess

                    @canAccess('export-loading-program-loading-slip')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('export-loading-slip.index') }}"
                            onclick="loadPageContent('{{ route('export-loading-slip.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Extended">Loading Slip</span></a>
                    </li>
                    @endcanAccess

                    @canAccess('export-loading-program-outer-items')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('export-outer-item.index') }}"
                            onclick="loadPageContent('{{ route('export-outer-item.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Extended">Outer Items</span></a>
                    </li>
                    @endcanAccess

                    @canAccess('export-loading-program-dispatch-qc')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('export-dispatch-qc.index') }}"
                            onclick="loadPageContent('{{ route('export-dispatch-qc.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Extended">Dispatch QC</span></a>
                    </li>
                    @endcanAccess

                    @canAccess('export-loading-program-second-weighbridge')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('export-second-weighbridge.index') }}"
                            onclick="loadPageContent('{{ route('export-second-weighbridge.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Extended">Second Weighbridge</span></a>
                    </li>
                    @endcanAccess

                    @canAccess('export-delivery-challan')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('export-delivery-challan.index') }}"
                            onclick="loadPageContent('{{ route('export-delivery-challan.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Extended">Delivery Challan</span></a>
                    </li>
                    @endcanAccess

                    @canAccess('export-order-addendum')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('export-order-addendum.index') }}"
                            onclick="loadPageContent('{{ route('export-order-addendum.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Extended">Addendum</span></a>
                    </li>
                    @endcanAccess

                    @canAccess('export-bill-of-lading')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('bill-of-lading.index') }}"
                            onclick="loadPageContent('{{ route('bill-of-lading.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span data-i18n="Extended">Bill Of
                                Lading</span></a>
                    </li>
                    @endcanAccess

                    @canAccess('export-commercial-invoice')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('commercial-invoice.index') }}"
                            onclick="loadPageContent('{{ route('commercial-invoice.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Extended">Commercial Invoice</span></a>
                    </li>
                    @endcanAccess

                    @canAccess('export-packing-list')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('packing-list.index') }}"
                            onclick="loadPageContent('{{ route('packing-list.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span data-i18n="Extended">Packing
                                List</span></a>
                    </li>
                    @endcanAccess

                    @canAccess('export-shipment-advise')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('shipment-advise.index') }}"
                            onclick="loadPageContent('{{ route('shipment-advise.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span data-i18n="Extended">Shipment
                                Advise</span></a>
                    </li>
                    @endcanAccess
                </ul>

            </li>
            @endcanAccess

            @canAccess('access-control')
            <li class="dropdown nav-item {{ request()->is('acl*') ? 'active' : '' }}" data-menu="dropdown"><a
                    class="dropdown-toggle nav-link d-flex align-items-center" href="javascript:;"
                    data-toggle="dropdown"><i class="ft-user-check"></i><span data-i18n="Apps">Access
                        Control</span></a>
                <ul class="dropdown-menu">
                    <!-- <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('roles.index') }}" onclick="loadPageContent('{{ route('roles.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span>Manage Roles &
                                Permission</span></a>
                    </li> -->
                    @canAccess('company')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('company.index') }}"
                            onclick="loadPageContent('{{ route('company.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Manage
                                Company</span></a>
                    </li>
                    @endcanAccess
                    @if (\App\Services\Backup\BackupSettings::canView())
                        <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                href="{{ route('database-backup.index') }}"
                                onclick="loadPageContent('{{ route('database-backup.index') }}')" data-toggle="dropdown"><i
                                    class="ft-arrow-right submenu-icon"></i><span>Database Backup</span></a>
                        </li>
                    @endif
                    @canAccess('user')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('users-test.index') }}"
                            onclick="loadPageContent('{{ route('users-test.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span data-i18n="Chat">Manage
                                Users</span></a>
                    </li>
                    @endcanAccess
                    {{-- @canAccess('permissions')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('permission.index') }}"
                            onclick="loadPageContent('{{ route('permission.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span data-i18n="Chat">Manage
                                Permissions</span></a>
                    </li>
                    @endcanAccess --}}
                </ul>
            </li>
            @endcanAccess
            @canAccess('reports')
            <li class="dropdown nav-item {{ request()->is('reports*') ? 'active' : '' }}" data-menu="dropdown"><a
                    class="dropdown-toggle nav-link d-flex align-items-center" href="javascript:;"
                    data-toggle="dropdown"><i class="ft-file-text"></i><span data-i18n="Apps">Reports</span></a>
                <ul class="dropdown-menu">
                    @canAccess('report-arrival-report')
                    <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu">
                        <a class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown">
                            <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Bootstrap Tables">Arrival</span>
                        </a>
                        <ul class="dropdown-menu">
                            @canAccess('master-arrival-report')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('arrival-history.index') }}"
                                    onclick="loadPageContent('{{ route('arrival-history.index') }}')"
                                    data-toggle="dropdown">
                                    <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Basic">Arrival
                                        Report</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('arrival-truck-detail-report')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('truck-detail.index') }}"
                                    onclick="loadPageContent('{{ route('truck-detail.index') }}')"
                                    data-toggle="dropdown">
                                    <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Basic">Truck Detail
                                        Report</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('arrival-truck-detail-gate-report')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('truck-detail-gate.index') }}"
                                    onclick="loadPageContent('{{ route('truck-detail-gate.index') }}')"
                                    data-toggle="dropdown">
                                    <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Basic">Truck Detail
                                        (Gate)
                                        Report</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('arrival-truck-summary-report')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('truck-summary.index') }}"
                                    onclick="loadPageContent('{{ route('truck-summary.index') }}')"
                                    data-toggle="dropdown">
                                    <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Basic">Truck Summary
                                        Report</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('arrival-truck-timestamp-report')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('truck-timestamp.index') }}"
                                    onclick="loadPageContent('{{ route('truck-timestamp.index') }}')"
                                    data-toggle="dropdown">
                                    <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Basic">Truck Timestamp
                                        Report</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('arrival-weighbridge-sample-money-report')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('weighbridge-sample-money.index') }}"
                                    onclick="loadPageContent('{{ route('weighbridge-sample-money.index') }}')"
                                    data-toggle="dropdown">
                                    <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Basic">Weighbridge
                                        and
                                        Sample Money Report</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('arrival-qc-analysis-report')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('qc-analysis.index') }}"
                                    onclick="loadPageContent('{{ route('qc-analysis.index') }}')"
                                    data-toggle="dropdown">
                                    <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Basic">QC Analysis
                                        Report</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('product-arrival-report')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('product-wise.index') }}"
                                    onclick="loadPageContent('{{ route('product-wise.index') }}')"
                                    data-toggle="dropdown">
                                    <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Basic">Product
                                        Arrival
                                        Report</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('bag-arrival-report')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center" href="{{ route('bag-wise.index') }}"
                                    onclick="loadPageContent('{{ route('bag-wise.index') }}')" data-toggle="dropdown">
                                    <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Basic">Bag Arrival
                                        Report</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('arrival-station-wise-qc-analysis-report')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('station-wise-qc-analysis.index') }}"
                                    onclick="loadPageContent('{{ route('station-wise-qc-analysis.index') }}')"
                                    data-toggle="dropdown">
                                    <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Basic">Station Wise
                                        QC
                                        Analysis Report</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('arrival-custom-qc-sample-report')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('custom-qc-sample.index') }}"
                                    onclick="loadPageContent('{{ route('custom-qc-sample.index') }}')"
                                    data-toggle="dropdown">
                                    <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Basic">Custom QC
                                        Sample
                                        Report</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('arrival-weight-difference-report')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('arrival-weight-report.index') }}"
                                    onclick="loadPageContent('{{ route('arrival-weight-report.index') }}')"
                                    data-toggle="dropdown">
                                    <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Basic">Arrival
                                        Weight
                                        Difference Report</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('sampling-workflow-turnaround-time-analysis-report')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('sampling-workflow.index') }}"
                                    onclick="loadPageContent('{{ route('sampling-workflow.index') }}')"
                                    data-toggle="dropdown">
                                    <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Basic">Sampling &
                                        Workflow Turnaround Time Analysis</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('gala-qc-analysis-report')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center" href="{{ route('gala-qc.index') }}"
                                    onclick="loadPageContent('{{ route('gala-qc.index') }}')" data-toggle="dropdown">
                                    <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Basic">Gala QC
                                        Analysis
                                        Report</span>
                                </a>
                            </li>
                            @endcanAccess
                        </ul>
                    </li>
                    @endcanAccess
                    @canAccess('report-sales-report')
                    <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu">
                        <a class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown">
                            <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Bootstrap Tables">Sales</span>
                        </a>
                        <ul class="dropdown-menu">
                            @canAccess('report-sales-withhold-amount')
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('reports.sales.withhold-amount') }}"
                                    onclick="loadPageContent('{{ route('reports.sales.withhold-amount') }}')"
                                    data-toggle="dropdown">
                                    <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Basic">Withhold
                                        Amount</span>
                                </a>
                            </li>
                            @endcanAccess
                        </ul>
                    </li>
                    @endcanAccess
                    @canAccess('report-ledger-report')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ url('transactions/report') }}"
                            onclick="loadPageContent('{{ url('transactions/report') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Ledger
                                Reports</span></a>
                    </li>
                    @endcanAccess
                    @canAccess('report-stock-report')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('reports.stock-report') }}"
                            onclick="loadPageContent('{{ route('reports.stock-report') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i><span>Stock
                                Report</span></a>
                    </li>
                    @endcanAccess
                    @canAccess('report-indicative-price')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('indicative-prices.reports') }}"
                            onclick="loadPageContent('{{ route('indicative-prices.reports') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span>Indicative Price
                                Reports</span></a>
                    </li>
                    @endcanAccess

                </ul>
            </li>
            @endcanAccess
            @canAccess('master')
            <li class="dropdown nav-item {{ request()->is('master*') ? 'active' : '' }}" data-menu="dropdown"><a
                    class="dropdown-toggle nav-link d-flex align-items-center" href="javascript:;"
                    data-toggle="dropdown"><i class="ft-grid"></i><span data-i18n="Tables">Master
                        Control</span></a>
                <ul class="dropdown-menu">
                    @canAccess('mill')
                    <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu"><a
                            class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Mill">Mill</span></a>
                        <ul class="dropdown-menu">
                            @canAccess('mill-variable')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('variable.index') }}"
                                    onclick="loadPageContent('{{ route('variable.index') }}')" data-toggle="dropdown"><i
                                        class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Variable">Variable</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('mill-milling-rate')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('milling-rate.index') }}"
                                    onclick="loadPageContent('{{ route('milling-rate.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Milling Rate">Milling Rate</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('mill-milling-rate')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('by-product-rate.index') }}"
                                    onclick="loadPageContent('{{ route('by-product-rate.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="By-Product Rate">Product Rate</span></a>
                            </li>
                            @endcanAccess
                        </ul>
                    </li>
                    @endcanAccess
                    @canAccess('product')
                    <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu"><a
                            class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Bootstrap Tables">Manage Locations</span></a>
                        <ul class="dropdown-menu">
                            @canAccess('company-locations')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('company-location.index') }}"
                                    onclick="loadPageContent('{{ route('company-location.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Basic">Company Locations</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('arrival-locations')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('arrival-location.index') }}"
                                    onclick="loadPageContent('{{ route('arrival-location.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Basic">Arrival Locations</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('arrival-sub-locations')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('arrival-sub-location.index') }}"
                                    onclick="loadPageContent('{{ route('arrival-sub-location.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Basic">Arrival Sub Locations</span></a>
                            </li>
                            @endcanAccess
                        </ul>
                    </li>
                    @endcanAccess
                    @canAccess('product')
                    <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu"><a
                            class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Bootstrap Tables">Manage Product</span></a>
                        <ul class="dropdown-menu">
                            @canAccess('category')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('category.index') }}"
                                    onclick="loadPageContent('{{ route('category.index') }}')" data-toggle="dropdown"><i
                                        class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Category</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('product')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('product.index') }}"
                                    onclick="loadPageContent('{{ route('product.index') }}')" data-toggle="dropdown"><i
                                        class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Basic">Product</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('product')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('product-slab-type.index') }}"
                                    onclick="loadPageContent('{{ route('product-slab-type.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Basic">Product Slab type</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('product')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('product-slab-type.order.index') }}"
                                    onclick="loadPageContent('{{ route('product-slab-type.order.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Basic">Product Slab Type Order By</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('product')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('product-slab.index') }}"
                                    onclick="loadPageContent('{{ route('product-slab.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Basic">Product Slab</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('product')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('export-product-slab.index') }}"
                                    onclick="loadPageContent('{{ route('export-product-slab.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Basic">Export Product Slab</span></a>
                            </li>
                            @endcanAccess

                            @canAccess('uom')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('unit_of_measure.index') }}"
                                    onclick="loadPageContent('{{ route('unit_of_measure.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Unit of mesurement</span></a>
                            </li>
                            @endcanAccess



                            @canAccess('sizes')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('color.index') }}"
                                    onclick="loadPageContent('{{ route('color.index') }}')" data-toggle="dropdown"><i
                                        class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Colors</span></a>
                            </li>
                            @endcanAccess


                            @canAccess('sizes')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('size.index') }}"
                                    onclick="loadPageContent('{{ route('size.index') }}')" data-toggle="dropdown"><i
                                        class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Sizes</span></a>
                            </li>
                            @endcanAccess

                            @canAccess('payment-terms')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('payment-term.index') }}"
                                    onclick="loadPageContent('{{ route('payment-term.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Payment Terms</span></a>
                            </li>
                            @endcanAccess

                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('stitching.index') }}"
                                    onclick="loadPageContent('{{ route('stitching.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Stitchings</span></a>
                            </li>
                        </ul>
                    </li>
                    @endcanAccess



                    @canAccess('manage-arrival')
                    <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu"><a
                            class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Bootstrap Tables">Manage Arrival</span></a>
                        <ul class="dropdown-menu">
                            @canAccess('location-type')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('location-type.index') }}"
                                    onclick="loadPageContent('{{ route('location-type.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board"> Location Types</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('truck-type')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('truck-type.index') }}"
                                    onclick="loadPageContent('{{ route('truck-type.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Truck Type</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('department')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('department.index') }}"
                                    onclick="loadPageContent('{{ route('department.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Department</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('request-by')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('request-by.index') }}"
                                    onclick="loadPageContent('{{ route('request-by.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Request By</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('truck-size-range')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('truck-size-ranges.index') }}"
                                    onclick="loadPageContent('{{ route('truck-size-ranges.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Truck Size Range</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('station')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('station.index') }}"
                                    onclick="loadPageContent('{{ route('truck-type.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Stations</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('qc-relief')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('qc-relief.index') }}"
                                    onclick="loadPageContent('{{ route('qc-relief.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Basic">Qc Relief</span></a>
                            </li>
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('arrival-qc-relief.index') }}"
                                    onclick="loadPageContent('{{ route('arrival-qc-relief.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Basic">Arrival QC Relief</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('weighbridge-amount')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('weighbridge-amount.index') }}"
                                    onclick="loadPageContent('{{ route('weighbridge-amount.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Basic">Weighbridge Amount</span></a>
                            </li>
                            @endcanAccess
                        </ul>
                    </li>
                    @endcanAccess
                    @canAccess('manage-production')
                    <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu"><a
                            class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                data-i18n="Bootstrap Tables">Manage Production</span></a>
                        <ul class="dropdown-menu">

                            @canAccess('plant')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('plant.index') }}"
                                    onclick="loadPageContent('{{ route('plant.index') }}')" data-toggle="dropdown"><i
                                        class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Plants</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('manage-production')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('production-recipe.index') }}"
                                    onclick="loadPageContent('{{ route('production-recipe.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Production Recipes</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('production-machine')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('production-machine.index') }}"
                                    onclick="loadPageContent('{{ route('production-machine.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Production Machines</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('fumigation-company')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('fumigation-company.index') }}"
                                    onclick="loadPageContent('{{ route('fumigation-company.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Fumigation Companies</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('inspection-company')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('inspection-company.index') }}"
                                    onclick="loadPageContent('{{ route('inspection-company.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Inspection Companies</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('brands')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('brands.index') }}"
                                    onclick="loadPageContent('{{ route('brands.index') }}')" data-toggle="dropdown"><i
                                        class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Brands</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('plant-breakdown-type')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('plant-breakdown-type.index') }}"
                                    onclick="loadPageContent('{{ route('plant-breakdown-type.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Plant Breakdown Type</span></a>
                            </li>
                            @endcanAccess
                            @canAccess('manage-production')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('production-settings.index') }}"
                                    onclick="loadPageContent('{{ route('production-settings.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Production Settings</span></a>
                            </li>
                            @endcanAccess
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('utility-report-variable.index') }}"
                                    onclick="loadPageContent('{{ route('utility-report-variable.index') }}')"
                                    data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i><span
                                        data-i18n="Extended">Utility Report Variables</span></a>
                            </li>
                        </ul>
                    </li>
                    @endcanAccess
                    @canAccess('raw-material-supplier')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('supplier.index') }}"
                            onclick="loadPageContent('{{ route('supplier.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Manage Suppliers</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('transporters')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('transporter.index') }}"
                            onclick="loadPageContent('{{ route('transporter.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Manage Transporters</span>
                        </a>
                    </li>
                    @endcanAccess
                    @canAccess('labour-rates')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('labour-rates.index') }}"
                            onclick="loadPageContent('{{ route('labour-rates.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Manage Labour Rates</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('customers')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('customer.index') }}"
                            onclick="loadPageContent('{{ route('customer.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Manage Customers</span>
                        </a>
                    </li>
                    @endcanAccess
                    @canAccess('pay-type')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('pay-type.index') }}"
                            onclick="loadPageContent('{{ route('pay-type.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Manage Pay Types</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('currency')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('currency.index') }}"
                            onclick="loadPageContent('{{ route('currency.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Manage Currency</span>
                        </a>
                    </li>
                    @endcanAccess

                    @if (canAccess('manage banks') || canAccess('view banks'))
                        <li data-menu="">
                            <a class="dropdown-item d-flex align-items-center" href="{{ route('bank.index') }}"
                                onclick="loadPageContent('{{ route('bank.index') }}')" data-toggle="dropdown"><i
                                    class="ft-arrow-right submenu-icon"></i>
                                <span data-i18n="Task Board">Bank Accounts</span>
                            </a>
                        </li>
                    @endif

                    @canAccess('master-banks')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('master-bank.index') }}"
                            onclick="loadPageContent('{{ route('master-bank.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Manage Banks</span>
                        </a>
                    </li>
                    @endcanAccess

                    @canAccess('raw-material-broker')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('broker.index') }}" onclick="loadPageContent('{{ route('broker.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Manage Brokers</span>
                        </a>
                    </li>
                    @endcanAccess
                    @canAccess('raw-material-supplier')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('vendor.index') }}" onclick="loadPageContent('{{ route('vendor.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Manage Vendors</span>
                        </a>
                    </li>
                    @endcanAccess
                    @canAccess('approval-modules')
                    <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu">
                        <a class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown">
                            <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Bootstrap Tables">Approval
                                Workflow</span>
                        </a>
                        <ul class="dropdown-menu">
                            <li data-menu="">
                                <a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('approval-modules.index') }}"
                                    onclick="loadPageContent('{{ route('approval-modules.index') }}')"
                                    data-toggle="dropdown">
                                    <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Basic">Approval
                                        Modules</span>
                                </a>
                            </li>
                        </ul>
                    </li>
                    @endcanAccess
                    @canAccess('master-others')
                    <li class="dropdown dropdown-submenu" data-menu="dropdown-submenu">
                        <a class="dropdown-item d-flex align-items-center dropdown-toggle" href="javascript:;"
                            data-toggle="dropdown">
                            <i class="ft-arrow-right submenu-icon"></i><span data-i18n="Bootstrap Tables">Others
                                Master</span>
                        </a>
                        <ul class="dropdown-menu">
                            @canAccess('manage-divisions')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('division.index') }}"
                                    onclick="loadPageContent('{{ route('division.index') }}')" data-toggle="dropdown"><i
                                        class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Manage Divisions</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('country')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('country.index') }}"
                                    onclick="loadPageContent('{{ route('country.index') }}')" data-toggle="dropdown"><i
                                        class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Manage Countries</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('city')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('cities.index') }}"
                                    onclick="loadPageContent('{{ route('cities.index') }}')" data-toggle="dropdown"><i
                                        class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Manage Cities</span>
                                </a>
                            </li>
                            @endcanAccess
                            @canAccess('ports')
                            <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                                    href="{{ route('ports.index') }}"
                                    onclick="loadPageContent('{{ route('ports.index') }}')" data-toggle="dropdown"><i
                                        class="ft-arrow-right submenu-icon"></i>
                                    <span data-i18n="Task Board">Manage Ports</span>
                                </a>
                            </li>
                            @endcanAccess
                        </ul>
                    </li>
                    @endcanAccess


                    @canAccess('arrival-doubt-trucks')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('raw-material.doubt-trucks.index') }}"
                            onclick="loadPageContent('{{ route('raw-material.doubt-trucks.index') }}')"
                            data-toggle="dropdown"><i class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Doubt Trucks</span>
                        </a>
                    </li>
                    @endcanAccess
                    @canAccess('hs-codes')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('hs-code.index') }}"
                            onclick="loadPageContent('{{ route('hs-code.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Manage Hs Codes</span>
                        </a>
                    </li>
                    @endcanAccess


                    @canAccess('clearing-agent')
                    <li data-menu=""><a class="dropdown-item d-flex align-items-center"
                            href="{{ route('clearing-agent.index') }}"
                            onclick="loadPageContent('{{ route('clearing-agent.index') }}')" data-toggle="dropdown"><i
                                class="ft-arrow-right submenu-icon"></i>
                            <span data-i18n="Task Board">Manage Clearing Agents</span>
                        </a>
                    </li>
                    @endcanAccess
                </ul>
            </li>
            @endcanAccess
        </ul>
    </div>
</div>