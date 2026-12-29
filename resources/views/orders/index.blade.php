@extends('layouts.app', ['title' => 'UPI Transaction Report', 'heading' => 'Transactions Report', 'subheading' => 'Track and manage your QR transactions efficiently with our detailed Transactions Report'])
@section('content')
    @php
        $fromValue = $from ? \Illuminate\Support\Carbon::parse($from)->format('d-m-Y') : '';
        $toValue = $to ? \Illuminate\Support\Carbon::parse($to)->format('d-m-Y') : '';
        $statusLabels = ['PENDING' => 'Pending', 'SUCCESS' => 'Success', 'FAILURE' => 'Failure'];
        $money = function ($value) {
            $amount = (float) $value;
            return '₹ '.((floor($amount) == $amount) ? number_format($amount, 0) : number_format($amount, 2));
        };
    @endphp
    <form class="card txn-search" method="GET" action="{{ route('orders.index') }}" id="txnSearch">
        <div class="card-head"><h2>Search</h2></div>
        <div class="card-body">
            <div class="search-grid">
                <div>
                    <label for="from">From Date</label>
                    <input id="from" name="from" type="text" value="{{ $fromValue }}" placeholder="dd-mm-yyyy" autocomplete="off">
                </div>
                <div>
                    <label for="to">To Date</label>
                    <input id="to" name="to" type="text" value="{{ $toValue }}" placeholder="dd-mm-yyyy" autocomplete="off">
                </div>
                <div>
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">Select Status</option>
                        @foreach ($statusLabels as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="amount">Amount</label>
                    <input id="amount" name="amount" type="text" inputmode="decimal" placeholder="Search transaction amount" value="{{ request('amount') }}">
                </div>
                <div>
                    <label for="client_txn_id">Client Txn ID</label>
                    <input id="client_txn_id" name="client_txn_id" type="text" placeholder="Search client transaction ID" value="{{ request('client_txn_id') }}">
                </div>
                <div>
                    <label for="p_info">Product Info</label>
                    <input id="p_info" name="p_info" type="text" placeholder="Search product info" value="{{ request('p_info') }}">
                </div>
                <div>
                    <label for="merchant_id">Merchant</label>
                    <select id="merchant_id" name="merchant_id">
                        <option value="">Select Merchant</option>
                        @foreach ($merchants as $merchant)
                            <option value="{{ $merchant->id }}" @selected((string) request('merchant_id') === (string) $merchant->id)>
                                {{ config('payments.providers.'.$merchant->provider, $merchant->provider) }}{{ $merchant->display_name ? ' · '.$merchant->display_name : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="search-actions is-wide">
                    <button class="btn" type="submit">Search</button>
                    <button class="btn" type="submit" name="export" value="1">Export Report</button>
                    <a class="btn outline" href="{{ route('orders.index') }}">Reset</a>
                </div>
            </div>
        </div>
    </form>

    <section class="txn-metrics">
        <article class="card metric-card">
            <div class="metric-avatar">
                <svg viewBox="0 0 800 800" aria-hidden="true"><path d="M400.001 733.333C584.095 733.333 733.335 584.093 733.335 400C733.335 215.905 584.095 66.6667 400.001 66.6667C215.906 66.6667 66.668 215.905 66.668 400C66.668 584.093 215.906 733.333 400.001 733.333Z" fill="#199B7B"/><path fill-rule="evenodd" clip-rule="evenodd" d="M312 290C312 277.85 321.85 268 334 268H466C478.15 268 488 277.85 488 290C488 302.15 478.15 312 466 312H422.237C432.845 328.073 438.173 346.766 438.486 365.259C438.893 389.331 430.822 413.986 413.687 433.076C404.323 443.507 392.579 451.912 378.731 457.619L415.556 494.444C424.148 503.035 424.148 516.965 415.556 525.556C406.965 534.148 393.035 534.148 384.444 525.556L321.119 462.233C313.297 454.405 312.897 443.706 316.234 436.109C319.485 428.706 327.028 422.287 337.125 421.949C337.129 421.948 337.133 421.948 337.137 421.948C358.131 421.24 372.137 413.495 380.944 403.684C390.017 393.577 394.728 379.971 394.492 366.004C394.256 352.048 389.097 338.654 379.603 328.88C370.372 319.377 355.789 312 334 312C321.85 312 312 302.15 312 290Z" fill="#15715B"/><path fill-rule="evenodd" clip-rule="evenodd" d="M312 366.522C312 354.371 321.85 344.522 334 344.522H466C478.15 344.522 488 354.371 488 366.522C488 378.672 478.15 388.522 466 388.522H334C321.85 388.522 312 378.672 312 366.522Z" fill="#15715B"/></svg>
            </div>
            <div>
                <strong>{{ $money($receivedAmount) }}</strong>
                <span>Received Amount</span>
            </div>
        </article>
        <article class="card metric-card">
            <div class="metric-avatar">
                <svg viewBox="0 0 800 800" aria-hidden="true"><path d="M698.999 533.333H600.999C558.665 533.333 533.332 558.667 533.332 601V699C533.332 741.333 558.665 766.667 600.999 766.667H698.999C741.332 766.667 766.665 741.333 766.665 699V601C766.665 558.667 741.332 533.333 698.999 533.333ZM720.999 615L641.999 707.333C638.999 711 634.332 713.333 629.665 713.333C629.332 713.333 629.332 713.333 628.999 713.333C624.332 713.333 619.999 711.667 616.665 708.333L580.332 672.333C573.665 665.667 573.665 654.667 580.332 648C586.999 641.333 597.999 641 604.665 648L627.999 671L694.665 593C700.999 585.667 711.665 585 718.999 591C726.332 597 726.999 608 720.999 615Z" fill="#15715B"/><path d="M533.335 699V601C533.335 558.667 558.668 533.333 601.001 533.333H699.001C712.335 533.333 723.668 536 733.335 540.667C733.335 540.333 733.335 540 733.335 539.333V260.333C733.335 139 661.001 66.6667 539.668 66.6667H260.335C139.001 66.6667 66.668 139 66.668 260.333V539.333C66.668 661 139.001 733.333 260.335 733.333H539.335C539.668 733.333 540.001 733.333 540.668 733.333C536.001 723.667 533.335 712.333 533.335 699Z" fill="#199B7B"/><path d="M233.332 475C219.665 475 208.332 463.667 208.332 450V350C208.332 336.333 219.665 325 233.332 325C246.999 325 258.332 336.333 258.332 350V450C258.332 463.667 246.999 475 233.332 475Z" fill="#15715B"/><path d="M400 475C386.333 475 375 463.667 375 450V350C375 336.333 386.333 325 400 325C413.667 325 425 336.333 425 350V450C425 463.667 413.667 475 400 475Z" fill="#15715B"/><path d="M566.668 475C553.001 475 541.668 463.667 541.668 450V350C541.668 336.333 553.001 325 566.668 325C580.335 325 591.668 336.333 591.668 350V450C591.668 463.667 580.335 475 566.668 475Z" fill="#15715B"/></svg>
            </div>
            <div>
                <strong>{{ $successCount }}</strong>
                <span>Number of Success Payment</span>
            </div>
        </article>
    </section>

    <section class="card pay-report-card txn-report">
        <div class="card-head"><h2>Transactions Report</h2></div>
        @if ($orders->isEmpty())
            <div class="txn-empty">
                <svg width="100" height="100" viewBox="0 0 800 800" fill="none" aria-hidden="true">
                    <path d="M541.305 121.663H258.637C176.303 121.663 109.637 188.663 109.637 270.663V584.33C109.637 666.33 176.637 733.33 258.637 733.33H540.971C623.305 733.33 689.971 666.33 689.971 584.33V270.663C690.305 188.33 623.305 121.663 541.305 121.663Z" fill="#199B7B"/>
                    <path d="M478.328 66.6667H321.66C286.993 66.6667 258.66 94.6668 258.66 129.333V160.667C258.66 195.333 286.66 223.333 321.327 223.333H478.328C512.994 223.333 540.994 195.333 540.994 160.667V129.333C541.328 94.6668 512.994 66.6667 478.328 66.6667Z" fill="#15715B"/>
                    <path d="M500.001 431.673H266.668C253.001 431.673 241.668 420.34 241.668 406.673C241.668 393.007 253.001 381.673 266.668 381.673H500.001C513.668 381.673 525.001 393.007 525.001 406.673C525.001 420.34 513.668 431.673 500.001 431.673Z" fill="#15715B"/>
                    <path d="M412.668 565.007H266.668C253.001 565.007 241.668 553.673 241.668 540.007C241.668 526.34 253.001 515.007 266.668 515.007H412.668C426.335 515.007 437.668 526.34 437.668 540.007C437.668 553.673 426.335 565.007 412.668 565.007Z" fill="#15715B"/>
                    <rect x="486" y="540" width="233.33" height="233.33" rx="61" fill="#15715B"/>
                    <path d="M620.722 656.478L660.261 616.954C665.246 611.97 665.246 603.721 660.261 598.738C655.276 593.754 647.024 593.754 642.039 598.738L602.5 638.263L562.961 598.738C557.976 593.754 549.724 593.754 544.739 598.738C539.754 603.721 539.754 611.97 544.739 616.954L584.278 656.478L544.739 696.003C539.754 700.987 539.754 709.236 544.739 714.219C547.318 716.797 550.584 718 553.85 718C557.116 718 560.382 716.797 562.961 714.219L602.5 674.694L642.039 714.219C644.617 716.797 647.884 718 651.15 718C654.416 718 657.682 716.797 660.261 714.219C665.246 709.236 665.246 700.987 660.261 696.003L620.722 656.478Z" fill="white"/>
                </svg>
                <h3>No Transaction Found</h3>
                <small>QR Transaction will appear here</small>
            </div>
        @else
            <div class="card-body">
                <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th class="col-index">#</th>
                            <th>Customer Name</th>
                            <th>Client Txn ID</th>
                            <th>Amount</th>
                            <th>UTR</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td class="col-index">{{ $orders->firstItem() + $loop->index }}</td>
                            <td>{{ $order->customer_name ?: '—' }}</td>
                            <td><a href="{{ route('orders.show', $order) }}">{{ $order->order_id }}</a></td>
                            <td>{{ $money($order->amount) }}</td>
                            <td>{{ $order->utr ?: '—' }}</td>
                            <td><span class="badge {{ $order->status }}">{{ $statusLabels[$order->status] ?? $order->status }}</span></td>
                            <td>{{ $order->create_date ? $order->create_date->format('d-m-Y h:i A') : '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
                {{ $orders->links() }}
            </div>
        @endif
    </section>

    <section class="card txn-status">
        <ul>
            <li><span class="st-pending">Pending</span> <span>: QR generated for receive payment</span></li>
            <li><span class="st-success">Success</span> <span>: Transaction successfully completed</span></li>
            <li><span class="st-failure">Failure</span> <span>: Transaction incomplete or failed</span></li>
        </ul>
    </section>
@endsection
