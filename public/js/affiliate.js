const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

function clearErrors(prefix) {
    const name = document.getElementById(prefix + '-name-error');
    const email = document.getElementById(prefix + '-email-error');
    const parent = document.getElementById(prefix + '-parent-error');
    const user = document.getElementById(prefix + '-user-error');
    const amount = document.getElementById(prefix + '-amount-error');
    [name, email, parent, user, amount].forEach(function (el) {
        if (el) {
            el.textContent = '';
        }
    });
}

function setStatus(id, message, ok) {
    const el = document.getElementById(id);
    if (!el) return;
    el.style.display = 'inline-flex';
    el.textContent = message;
    el.className = 'status ' + (ok ? 'ok' : 'fail');
    if (ok) {
        clearTimeout(el._statusTimeout);
        el._statusTimeout = setTimeout(function () {
            el.style.display = 'none';
        }, 1000);
    }
}

function appendUserToSelects(user) {
    const optionLabel = user.id + ' \u2013 ' + user.name;
    const parentSelect = document.getElementById('user-parent');
    const saleSelect = document.getElementById('sale-user');
    const option1 = document.createElement('option');
    option1.value = user.id;
    option1.textContent = optionLabel;
    parentSelect.appendChild(option1);
    const option2 = document.createElement('option');
    option2.value = user.id;
    option2.textContent = optionLabel;
    saleSelect.appendChild(option2);
}

function appendUserRow(user) {
    const tbody = document.querySelector('#user-table tbody');
    const placeholder = tbody.querySelector('tr td[colspan="5"]');
    if (placeholder) {
        placeholder.closest('tr').remove();
    }
    const tr = document.createElement('tr');
    tr.setAttribute('data-user-row', String(user.id));
    const tdId = document.createElement('td');
    const tdName = document.createElement('td');
    const tdEmail = document.createElement('td');
    const tdParent = document.createElement('td');
    const tdBalance = document.createElement('td');
    tdId.textContent = String(user.id);
    tdName.textContent = user.name;
    tdEmail.textContent = user.email;
    tdParent.setAttribute('data-user-parent', String(user.id));
    if (user.parent) {
        const span = document.createElement('span');
        span.className = 'pill';
        span.textContent = user.parent.name + ' (id ' + user.parent.id + ')';
        tdParent.appendChild(span);
    } else {
        const span = document.createElement('span');
        span.className = 'pill pill-muted';
        span.textContent = 'Root';
        tdParent.appendChild(span);
    }
    tdBalance.setAttribute('data-user-balance', String(user.id));
    tdBalance.textContent = '0.00';
    tr.appendChild(tdId);
    tr.appendChild(tdName);
    tr.appendChild(tdEmail);
    tr.appendChild(tdParent);
    tr.appendChild(tdBalance);
    tbody.appendChild(tr);
}

document.getElementById('user-form').addEventListener('submit', function (event) {
    event.preventDefault();
    clearErrors('user');

    const name = document.getElementById('user-name').value.trim();
    const email = document.getElementById('user-email').value.trim();
    const parentId = document.getElementById('user-parent').value || null;

    fetch('/users', {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({
            name: name,
            email: email,
            parent_id: parentId
        })
    }).then(function (response) {
        if (!response.ok) {
            return response.json().then(function (data) {
                throw data;
            });
        }
        return response.json();
    }).then(function (user) {
        document.getElementById('user-name').value = '';
        document.getElementById('user-email').value = '';
        document.getElementById('user-parent').value = '';
        appendUserToSelects(user);
        appendUserRow(user);
        setStatus('user-status', 'User created with id ' + user.id + '.', true);
    }).catch(function (error) {
        if (error && error.errors) {
            if (error.errors.name) {
                document.getElementById('user-name-error').textContent = error.errors.name[0];
            }
            if (error.errors.email) {
                document.getElementById('user-email-error').textContent = error.errors.email[0];
            }
            if (error.errors.parent_id) {
                document.getElementById('user-parent-error').textContent = error.errors.parent_id[0];
            }
        }
        setStatus('user-status', 'Could not create user.', false);
    });
});

document.getElementById('sale-form').addEventListener('submit', function (event) {
    event.preventDefault();
    clearErrors('sale');

    const userId = document.getElementById('sale-user').value;
    const amount = document.getElementById('sale-amount').value;

    fetch('/sales', {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({
            user_id: userId,
            amount: amount
        })
    }).then(function (response) {
        if (!response.ok) {
            return response.json().then(function (data) {
                throw data;
            });
        }
        return response.json();
    }).then(function (sale) {
        document.getElementById('sale-amount').value = '';
        setStatus('sale-status', 'Sale recorded and payouts generated.', true);
        renderPayouts(sale);
    }).catch(function (error) {
        if (error && error.errors) {
            if (error.errors.user_id) {
                document.getElementById('sale-user-error').textContent = error.errors.user_id[0];
            }
            if (error.errors.amount) {
                document.getElementById('sale-amount-error').textContent = error.errors.amount[0];
            }
        }
        setStatus('sale-status', 'Could not record sale.', false);
    });
});

function renderPayouts(sale) {
    const summary = document.getElementById('payout-summary');
    const table = document.getElementById('payout-table');
    const tbody = table.querySelector('tbody');

    tbody.innerHTML = '';

    if (!sale || !sale.payouts || sale.payouts.length === 0) {
        summary.textContent = 'Sale ' + sale.id + ' created with no eligible affiliates in the first five levels.';
        table.style.display = 'none';
        return;
    }

    summary.innerHTML = '';
    const titleSpan = document.createElement('span');
    const badge = document.createElement('span');
    badge.className = 'pill pill-sky';
    badge.textContent = 'Sale ' + sale.id + ' \u00b7 Amount ' + Number(sale.amount).toFixed(2);
    titleSpan.textContent = 'Commission distributed to ' + sale.payouts.length + ' affiliate users.';
    summary.appendChild(titleSpan);
    summary.appendChild(document.createTextNode(' '));
    summary.appendChild(badge);

    sale.payouts.sort(function (a, b) {
        return a.level - b.level;
    }).forEach(function (payout) {
        const tr = document.createElement('tr');
        const tdLevel = document.createElement('td');
        const tdUser = document.createElement('td');
        const tdAmount = document.createElement('td');
        tdLevel.textContent = String(payout.level);
        tdUser.textContent = payout.user ? payout.user.name + ' (id ' + payout.user_id + ')' : String(payout.user_id);
        tdAmount.textContent = Number(payout.commission_amount).toFixed(2);
        tr.appendChild(tdLevel);
        tr.appendChild(tdUser);
        tr.appendChild(tdAmount);
        tbody.appendChild(tr);

        const balanceCell = document.querySelector('[data-user-balance="' + payout.user_id + '"]');
        if (balanceCell) {
            const current = parseFloat(balanceCell.textContent) || 0;
            const next = current + parseFloat(payout.commission_amount);
            balanceCell.textContent = next.toFixed(2);
        }
    });

    table.style.display = 'table';
}

if (window.lastSaleJson) {
    renderPayouts(window.lastSaleJson);
}

