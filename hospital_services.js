'use strict';

const page = document.querySelector('.hospital-services');
const service = page.dataset.service;
const canEdit = page.dataset.edit === '1';
const canDelete = page.dataset.delete === '1';
const statuses = ['Scheduled', 'Completed', 'Cancelled'];
const configs = {
    departments: {
        id: 'DepartmentID',
        columns: { DepartmentID: 'ID', DepartmentName: 'Name', Location: 'Location', Phone: 'Phone' },
        filters: [['q', 'Department name or location']],
        fields: [['DepartmentName', 'Name', 'text', true], ['Location', 'Location'], ['Phone', 'Phone', 'tel']]
    },
    patients: {
        id: 'PatientID',
        columns: { PatientID: 'ID', FirstName: 'First name', LastName: 'Last name',
            DateOfBirth: 'Birth date', Gender: 'Gender', Phone: 'Phone', Email: 'Email',
            Address: 'Address', BloodType: 'Blood type' },
        filters: [['q', 'Patient name or ID']],
        fields: [['FirstName', 'First name', 'text', true], ['LastName', 'Last name', 'text', true],
            ['DateOfBirth', 'Birth date', 'date', true], ['Gender', 'Gender', ['Male', 'Female', 'Other'], true],
            ['Phone', 'Phone', 'tel'], ['Email', 'Email', 'email'], ['Address', 'Address'],
            ['BloodType', 'Blood type', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']]]
    },
    appointments: {
        id: 'AppointmentID',
        columns: { AppointmentID: 'ID', PatientName: 'Patient', DoctorName: 'Doctor',
            AppointmentDate: 'Date and time', Reason: 'Reason', Status: 'Status' },
        filters: [['patient', 'Patient name or ID'], ['doctor', 'Doctor name or ID'],
            ['date', 'Date', 'date'], ['status', 'Status', statuses]],
        fields: [['PatientID', 'Patient ID', 'number', true], ['DoctorID', 'Doctor ID', 'number', true],
            ['AppointmentDate', 'Date and time', 'datetime-local', true], ['Reason', 'Reason']]
    }
};

const config = configs[service];
const endpoint = service + '_api.php';
const search = document.querySelector('#service-search');
const editor = document.querySelector('#service-editor');
const add = document.querySelector('#service-add');
const table = document.querySelector('#service-table');
const feedback = document.querySelector('#service-message');
const error = document.querySelector('#service-error');
let csrfToken = '';
let editingId = null;
let requestNumber = 0;
let saving = false;

function field([name, label, type = 'text', required = false]) {
    const wrapper = document.createElement('label');
    wrapper.textContent = label;
    const control = document.createElement(Array.isArray(type) ? 'select' : 'input');
    control.name = name;
    control.required = required;
    if (Array.isArray(type)) {
        control.add(new Option(required ? 'Select…' : 'Any / none', ''));
        type.forEach(value => control.add(new Option(value, value)));
    } else {
        control.type = type;
        if (type === 'number') control.min = '1';
    }
    wrapper.append(control);
    return wrapper;
}

function button(label, action) {
    const control = document.createElement('button');
    control.type = 'button';
    control.textContent = label;
    control.addEventListener('click', action);
    return control;
}

async function request(url, options) {
    const response = await fetch(url, options);
    if (response.redirected) {
        window.location.assign('login.php');
        throw new Error('Please sign in again.');
    }
    if (!response.headers.get('content-type')?.includes('application/json')) {
        throw new Error('The server did not return JSON. Check that PHP and the database are running.');
    }
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || 'The request could not be completed.');
    return data;
}

function showError(message) {
    error.textContent = message;
    error.hidden = !message;
}

function openEditor(record = null) {
    editingId = record?.[config.id] ?? null;
    editor.reset();
    document.querySelector('#editor-title').textContent = record ? 'Edit record' : 'Add record';
    for (const [name, , type] of config.fields) {
        const value = record?.[name] ?? '';
        editor.elements.namedItem(name).value = type === 'datetime-local'
            ? String(value).replace(' ', 'T').slice(0, 16) : value;
    }
    editor.hidden = false;
    editor.querySelector('input, select').focus();
}

function render(rows) {
    const head = table.tHead;
    head.replaceChildren();
    const header = head.insertRow();
    for (const label of Object.values(config.columns).concat(canEdit ? ['Actions'] : [])) {
        const cell = document.createElement('th');
        cell.scope = 'col';
        cell.textContent = label;
        header.append(cell);
    }

    const body = table.tBodies[0];
    body.replaceChildren();
    for (const record of rows) {
        const row = body.insertRow();
        Object.keys(config.columns).forEach(key => {
            row.insertCell().textContent = record[key] ?? '—';
        });
        if (!canEdit) continue;

        const actions = document.createElement('div');
        actions.className = 'service-actions';
        row.insertCell().append(actions);
        actions.append(button('Edit', () => openEditor(record)));
        if (service === 'appointments') {
            const statusField = field(['Status', 'Status', statuses, true]);
            const select = statusField.querySelector('select');
            select.remove(0);
            select.value = record.Status;
            actions.append(statusField, button('Update status', () => save({
                action: 'update_status', AppointmentID: record.AppointmentID, Status: select.value
            }, 'Appointment status updated.')));
        }
        if (canDelete) {
            actions.append(button('Delete', () => {
                if (window.confirm('Delete this record?')) {
                    save({ action: 'delete', [config.id]: record[config.id] }, 'Record deleted.');
                }
            }));
        }
    }
}

async function load(success = '') {
    const current = ++requestNumber;
    showError('');
    feedback.textContent = 'Loading records…';
    if (add) add.disabled = !csrfToken || saving;

    try {
        const params = new URLSearchParams(new FormData(search));
        for (const [name] of config.filters) {
            const value = params.get(name).trim();
            if (value) params.set(name, value);
            else params.delete(name);
        }
        const data = await request(endpoint + '?' + params);
        if (current !== requestNumber) return;

        const rows = data[service];
        if (!Array.isArray(rows)) throw new Error('The server response is missing records.');
        csrfToken = data.csrfToken ?? '';
        render(rows);
        const count = rows.length ? rows.length + ' record(s)' : 'No matching records.';
        feedback.textContent = success ? success + ' ' + count : count;
    } catch (failure) {
        if (current !== requestNumber) return;
        feedback.textContent = success;
        showError(failure.message);
    } finally {
        if (add && current === requestNumber) add.disabled = !csrfToken || saving;
    }
}

async function save(body, success, onSuccess = () => {}) {
    if (saving || !csrfToken) return;
    saving = true;
    showError('');
    const controls = [...table.querySelectorAll('button, select'), ...editor.querySelectorAll('button'), add];
    controls.forEach(control => { control.disabled = true; });

    try {
        await request(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
            body: JSON.stringify(body)
        });
        onSuccess();
        await load(success);
    } catch (failure) {
        showError(failure.message);
    } finally {
        saving = false;
        controls.forEach(control => { control.disabled = false; });
        add.disabled = !csrfToken;
    }
}

document.querySelector('#service-filters').append(...config.filters.map(field));
search.addEventListener('submit', event => {
    event.preventDefault();
    if (!saving) load();
});
if (editor) {
    document.querySelector('#editor-fields').append(...config.fields.map(field));
    add.addEventListener('click', () => openEditor());
    document.querySelector('#editor-close').addEventListener('click', () => { editor.hidden = true; });
    editor.addEventListener('submit', event => {
        event.preventDefault();
        const values = Object.fromEntries(new FormData(editor));
        const body = editingId === null
            ? { ...values, action: 'create' }
            : { ...values, action: 'update', [config.id]: editingId };
        save(body, 'Record saved.', () => { editor.hidden = true; });
    });
}
load();
