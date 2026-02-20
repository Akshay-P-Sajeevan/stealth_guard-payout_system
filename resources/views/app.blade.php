<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Affiliate Payout System</title>
    <link rel="stylesheet" href="{{ asset('css/affiliate.css') }}">
</head>
<body>
    <div class="shell">
        <div class="shell-header">
            <div class="shell-header-left">
                <div class="app-title">Affiliate payout console</div>
            </div>
        </div>

        <div class="container">
            <div class="left-column">
                <div class="hero">
                    <div class="badge"><span></span>Multi-level affiliate payouts</div>
                    <h1>Manage users and commissions</h1>
                    <div class="hero-sub">
                        <span>Build the affiliate hierarchy and attach sales to any user.</span>
                        <span>Commissions are distributed up to five levels automatically.</span>
                    </div>
                </div>

                <div class="grid">
                    <div class="card">
                        <h2>Create user</h2>
                        <p>Add a user and optionally choose a parent to build the affiliate tree.</p>
                        <form id="user-form">
                            <div class="field-group">
                                <label for="user-name">Name</label>
                                <input id="user-name" name="name" type="text" autocomplete="off" placeholder="Enter full name">
                                <div class="error" id="user-name-error"></div>
                            </div>
                            <div class="field-group">
                                <label for="user-email">Email</label>
                                <input id="user-email" name="email" type="email" autocomplete="off" placeholder="name@example.com">
                                <div class="error" id="user-email-error"></div>
                            </div>
                            <div class="field-group">
                                <label for="user-parent">Parent (optional)</label>
                                <select id="user-parent" name="parent_id">
                                    <option value="">No parent</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}">{{ $user->id }} – {{ $user->name }}</option>
                                    @endforeach
                                </select>
                                <div class="error" id="user-parent-error"></div>
                            </div>
                            <button type="submit">
                                <span>Create user</span>
                            </button>
                        </form>
                        <div id="user-status" class="status" style="display:none;"></div>
                    </div>

                    <div class="card card-secondary">
                        <h2>Record sale</h2>
                        <p>Choose the seller and amount. Payouts will be distributed up the parent chain.</p>
                        <form id="sale-form">
                            <div class="field-group">
                                <label for="sale-user">Seller</label>
                                <select id="sale-user" name="user_id">
                                    <option value="">Select user</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}">{{ $user->id }} – {{ $user->name }}</option>
                                    @endforeach
                                </select>
                                <div class="error" id="sale-user-error"></div>
                            </div>
                            <div class="field-group">
                                <label for="sale-amount">Amount</label>
                                <input id="sale-amount" name="amount" type="number" min="0.01" step="0.01" placeholder="e.g. 1000.00">
                                <div class="error" id="sale-amount-error"></div>
                            </div>
                            <button type="submit">
                                <span>Record sale and payouts</span>
                            </button>
                        </form>
                        <div id="sale-status" class="status" style="display:none;"></div>
                    </div>
                </div>
            </div>

            <div class="right-column">
                <div class="card">
                    <div class="payout-header">
                        <div>
                            <h2>Last payout breakdown</h2>
                            <p>See how commission was distributed for the most recently recorded sale.</p>
                        </div>
                        <button type="button" class="button-ghost" onclick="window.location.reload()">
                            Refresh
                        </button>
                    </div>
                    <div id="payout-summary" class="summary-text">No sale recorded yet.</div>
                    <table id="payout-table" style="display:none;">
                        <thead>
                        <tr>
                            <th>Level</th>
                            <th>Affiliate</th>
                            <th>Commission</th>
                        </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <div class="card" style="margin-top:16px;">
                    <h2>Users</h2>
                    <p>Current users with their parent and commission balance.</p>
                    <table id="user-table">
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Parent</th>
                            <th>Balance</th>
                        </tr>
                        </thead>
                        <tbody>
                        @if ($users->isEmpty())
                            <tr>
                                <td colspan="5">No users available yet.</td>
                            </tr>
                        @else
                            @foreach($users as $user)
                                <tr data-user-row="{{ $user->id }}">
                                    <td>{{ $user->id }}</td>
                                    <td>{{ $user->name }}</td>
                                    <td>{{ $user->email }}</td>
                                    <td data-user-parent="{{ $user->id }}">
                                        @if ($user->parent)
                                            <span class="pill">{{ $user->parent->name }} (id {{ $user->parent->id }})</span>
                                        @else
                                            <span class="pill pill-muted">Root</span>
                                        @endif
                                    </td>
                                    <td data-user-balance="{{ $user->id }}">{{ number_format((float) $user->commission_balance, 2, '.', '') }}</td>
                                </tr>
                            @endforeach
                        @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        @if ($lastSale)
        window.lastSaleJson = @json($lastSale);
        @endif
    </script>
    <script src="{{ asset('js/affiliate.js') }}" defer></script>
</body>
</html>

