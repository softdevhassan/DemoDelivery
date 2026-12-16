/**
 * Demo Delivery Logistics — Dynamic Inward Manifest & Bilty Intake Component
 * Alpine.js component: biltyTable
 */

export function createBiltyTable(config = {}) {
    return {
        // Master Reference Data
        trucks: config.trucks || [],
        parties: config.parties || [],

        // Manifest Header State
        code: config.draft?.code || '',
        truck_id: config.draft?.truck_id || '',
        arrival_date: config.draft?.arrival_date || config.defaultDate || new Date().toISOString().split('T')[0],
        origin_station: config.draft?.origin_station || config.defaultOrigin || 'Lahore',
        driver_name: config.draft?.driver_name || '',
        driver_phone: config.draft?.driver_phone || '',
        challan_no: config.draft?.challan_no || '',
        declared_bilty_count: config.draft?.declared_bilty_count || 10,
        declared_voucher_amount: config.draft?.declared_voucher_amount || '',
        notes: config.draft?.notes || '',

        // Rows State
        rows: [],

        // Autosave & Persistence State
        autosaveStatus: 'saved', // 'saved' | 'saving' | 'unsaved' | 'offline' | 'error'
        lastSavedTime: '',
        isSaving: false,
        isFinalizing: false,
        hasUnsavedChanges: false,
        autosaveTimer: null,
        debounceMs: 2500,
        localStorageKey: 'demodelivery_inward_manifest_draft',
        hasLocalBackup: false,
        localBackupTime: '',

        init() {
            // Check LocalStorage backup
            this.checkLocalStorage();

            // Populate rows from draft if available
            if (config.draft && Array.isArray(config.draft.bilties) && config.draft.bilties.length > 0) {
                this.rows = config.draft.bilties.map((b, idx) => ({
                    id: 'bilty_' + Date.now() + '_' + idx,
                    code: b.code || '',
                    manual_bilty_no: b.manual_bilty_no || '',
                    party_id: b.party_id || '',
                    receiver_name: b.receiver_name || '',
                    sender_name: b.sender_name || '',
                    receiver_phone: b.receiver_phone || '',
                    receiver_address: b.receiver_address || '',
                    item_name: b.item_name || '',
                    weight: b.weight || '',
                    booked_packages: parseInt(b.booked_packages, 10) || 1,
                    received_packages: parseInt(b.received_packages, 10) || 1,
                    freight_amount: parseFloat(b.freight_amount) || 0,
                    labour_amount: parseFloat(b.labour_amount) || 0,
                    other_charges: parseFloat(b.other_charges) || 0,
                    payment_type: b.payment_type || 'to_pay',
                }));
                this.declared_bilty_count = this.rows.length;
                this.lastSavedTime = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
                this.autosaveStatus = 'saved';
            } else {
                // Initialize default rows to match declared_bilty_count
                this.generateInitialRows(parseInt(this.declared_bilty_count, 10) || 10);
            }

            // Sync driver info if truck is pre-selected
            if (this.truck_id) {
                this.syncDriverInfo(this.truck_id);
            }

            // Autosave before window unload
            window.addEventListener('beforeunload', () => {
                this.saveToLocalStorage();
            });
        },

        createEmptyRow() {
            return {
                id: 'bilty_' + Date.now() + '_' + Math.random().toString(36).substring(2, 9),
                code: '',
                manual_bilty_no: '',
                party_id: '',
                receiver_name: '',
                sender_name: '',
                receiver_phone: '',
                receiver_address: '',
                item_name: '',
                weight: '',
                booked_packages: 1,
                received_packages: 1,
                freight_amount: 0,
                labour_amount: 0,
                other_charges: 0,
                payment_type: 'to_pay',
            };
        },

        generateInitialRows(count) {
            const target = Math.max(1, count);
            const newRows = [];
            for (let i = 0; i < target; i++) {
                newRows.push(this.createEmptyRow());
            }
            this.rows = newRows;
        },

        onTruckChange(truckId) {
            this.truck_id = truckId;
            this.syncDriverInfo(truckId);
            this.markDirty();
        },

        syncDriverInfo(truckId) {
            const found = this.trucks.find(t => String(t.id) === String(truckId));
            if (found) {
                this.driver_name = found.driver_name || '';
                this.driver_phone = found.driver_phone || '';
            }
        },

        onBiltyCountChange() {
            let targetCount = parseInt(this.declared_bilty_count, 10);
            if (isNaN(targetCount) || targetCount < 1) {
                targetCount = 1;
            }

            const currentCount = this.rows.length;

            if (targetCount > currentCount) {
                // Add new rows while preserving existing rows
                const toAdd = targetCount - currentCount;
                for (let i = 0; i < toAdd; i++) {
                    this.rows.push(this.createEmptyRow());
                }
            } else if (targetCount < currentCount) {
                // Remove only empty rows from the end, preserving any row that has user data
                let countToRemove = currentCount - targetCount;
                for (let i = this.rows.length - 1; i >= 0 && countToRemove > 0; i--) {
                    const row = this.rows[i];
                    const isEmpty = !row.manual_bilty_no && !row.receiver_name && !row.item_name && (!row.freight_amount || row.freight_amount === 0);
                    if (isEmpty) {
                        this.rows.splice(i, 1);
                        countToRemove--;
                    }
                }
                // Update declared count to actual rows length if we couldn't remove all (to protect data)
                this.declared_bilty_count = this.rows.length;
            }

            this.markDirty();
        },

        addRow(afterIndex = null) {
            const newRow = this.createEmptyRow();
            if (afterIndex !== null && afterIndex >= 0 && afterIndex < this.rows.length) {
                this.rows.splice(afterIndex + 1, 0, newRow);
            } else {
                this.rows.push(newRow);
            }
            this.declared_bilty_count = this.rows.length;
            this.markDirty();
        },

        removeRow(index) {
            if (this.rows.length <= 1) {
                // Clear row instead of removing last row
                this.rows[0] = this.createEmptyRow();
            } else {
                this.rows.splice(index, 1);
            }
            this.declared_bilty_count = this.rows.length;
            this.markDirty();
        },

        duplicateRow(index) {
            const src = this.rows[index];
            if (!src) return;

            const cloned = {
                id: 'bilty_' + Date.now() + '_' + Math.random().toString(36).substring(2, 9),
                code: '',
                manual_bilty_no: '', // Blank out bilty number to prevent accidental duplicates
                party_id: src.party_id || '',
                receiver_name: src.receiver_name || '',
                sender_name: src.sender_name || '',
                receiver_phone: src.receiver_phone || '',
                receiver_address: src.receiver_address || '',
                item_name: src.item_name || '',
                weight: src.weight || '',
                booked_packages: src.booked_packages || 1,
                received_packages: src.received_packages || 1,
                freight_amount: src.freight_amount || 0,
                labour_amount: src.labour_amount || 0,
                other_charges: src.other_charges || 0,
                payment_type: src.payment_type || 'to_pay',
            };

            this.rows.splice(index + 1, 0, cloned);
            this.declared_bilty_count = this.rows.length;
            this.markDirty();
        },

        clearEmptyRows() {
            const filledRows = this.rows.filter(r => {
                return (r.manual_bilty_no && r.manual_bilty_no.trim() !== '') ||
                    (r.receiver_name && r.receiver_name.trim() !== '') ||
                    (r.item_name && r.item_name.trim() !== '') ||
                    (parseFloat(r.freight_amount) > 0);
            });

            if (filledRows.length > 0) {
                this.rows = filledRows;
                this.declared_bilty_count = filledRows.length;
            } else {
                this.rows = [this.createEmptyRow()];
                this.declared_bilty_count = 1;
            }

            this.markDirty();
        },

        onPartySelect(index, partyId) {
            const row = this.rows[index];
            if (!row) return;

            if (!partyId) {
                row.party_id = '';
                this.markDirty();
                return;
            }

            const party = this.parties.find(p => String(p.id) === String(partyId));
            if (party) {
                row.party_id = party.id;
                row.receiver_name = party.name;
                row.receiver_phone = party.phone || '';
                row.receiver_address = party.address || '';
                if (party.is_monthly_credit) {
                    row.payment_type = 'monthly_credit';
                }
            }

            this.markDirty();
        },

        // Row Computations
        getRowShortage(row) {
            const booked = parseInt(row.booked_packages, 10) || 0;
            const received = parseInt(row.received_packages, 10) || 0;
            return Math.max(0, booked - received);
        },

        getRowNet(row) {
            const freight = parseFloat(row.freight_amount) || 0;
            const labour = parseFloat(row.labour_amount) || 0;
            const other = parseFloat(row.other_charges) || 0;
            return freight + labour + other;
        },

        // Summary Computations
        totalBiltys() {
            return this.rows.filter(r => {
                return (r.manual_bilty_no && r.manual_bilty_no.trim() !== '') ||
                    (r.receiver_name && r.receiver_name.trim() !== '');
            }).length || this.rows.length;
        },

        totalBooked() {
            return this.rows.reduce((sum, r) => sum + (parseInt(r.booked_packages, 10) || 0), 0);
        },

        totalReceived() {
            return this.rows.reduce((sum, r) => sum + (parseInt(r.received_packages, 10) || 0), 0);
        },

        totalShortages() {
            return this.rows.reduce((sum, r) => sum + this.getRowShortage(r), 0);
        },

        totalFreight() {
            return this.rows.reduce((sum, r) => sum + this.getRowNet(r), 0);
        },

        formatMoney(num) {
            return Number(num || 0).toLocaleString('en-PK', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 2,
            });
        },

        // Autosave Engine
        markDirty() {
            this.hasUnsavedChanges = true;
            this.autosaveStatus = 'unsaved';

            // Immediate LocalStorage Backup on every keystroke
            this.saveToLocalStorage();

            // Clear existing debounce timer
            if (this.autosaveTimer) {
                clearTimeout(this.autosaveTimer);
            }

            // Schedule background AJAX autosave (debounced 2.5s)
            this.autosaveTimer = setTimeout(() => {
                this.performAutosave();
            }, this.debounceMs);
        },

        saveToLocalStorage() {
            try {
                const payload = {
                    timestamp: new Date().toISOString(),
                    code: this.code,
                    truck_id: this.truck_id,
                    arrival_date: this.arrival_date,
                    origin_station: this.origin_station,
                    driver_name: this.driver_name,
                    driver_phone: this.driver_phone,
                    challan_no: this.challan_no,
                    declared_bilty_count: this.declared_bilty_count,
                    declared_voucher_amount: this.declared_voucher_amount,
                    notes: this.notes,
                    rows: this.rows,
                };
                localStorage.setItem(this.localStorageKey, JSON.stringify(payload));
            } catch (e) {
                console.warn('LocalStorage save error:', e);
            }
        },

        checkLocalStorage() {
            try {
                const raw = localStorage.getItem(this.localStorageKey);
                if (!raw) return;
                const parsed = JSON.parse(raw);
                if (parsed && Array.isArray(parsed.rows) && parsed.rows.length > 0 && !config.draft) {
                    this.hasLocalBackup = true;
                    const date = new Date(parsed.timestamp);
                    this.localBackupTime = date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
                }
            } catch (e) {
                this.hasLocalBackup = false;
            }
        },

        restoreFromLocalStorage() {
            try {
                const raw = localStorage.getItem(this.localStorageKey);
                if (!raw) return;
                const parsed = JSON.parse(raw);

                this.code = parsed.code || '';
                this.truck_id = parsed.truck_id || '';
                this.arrival_date = parsed.arrival_date || this.arrival_date;
                this.origin_station = parsed.origin_station || 'Lahore';
                this.driver_name = parsed.driver_name || '';
                this.driver_phone = parsed.driver_phone || '';
                this.challan_no = parsed.challan_no || '';
                this.declared_bilty_count = parsed.declared_bilty_count || parsed.rows.length;
                this.declared_voucher_amount = parsed.declared_voucher_amount || '';
                this.notes = parsed.notes || '';
                this.rows = parsed.rows || [];

                this.hasLocalBackup = false;
                this.markDirty();

                if (window.notify) {
                    window.notify('success', 'Restored previous unfinished manifest from local backup.');
                }
            } catch (e) {
                console.error('Error restoring local storage:', e);
            }
        },

        dismissLocalBackup() {
            this.hasLocalBackup = false;
            localStorage.removeItem(this.localStorageKey);
        },

        async performAutosave() {
            if (this.isSaving || !this.hasUnsavedChanges) return;

            // Check if online
            if (!navigator.onLine) {
                this.autosaveStatus = 'offline';
                return;
            }

            this.isSaving = true;
            this.autosaveStatus = 'saving';

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const autosaveUrl = typeof window.appUrl === 'function' ? window.appUrl('truck-arrivals/autosave') : '/truck-arrivals/autosave';
                const response = await fetch(autosaveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({
                        code: this.code,
                        truck_id: this.truck_id || null,
                        arrival_date: this.arrival_date,
                        origin_station: this.origin_station,
                        driver_name: this.driver_name,
                        driver_phone: this.driver_phone,
                        challan_no: this.challan_no,
                        declared_bilty_count: this.declared_bilty_count,
                        declared_voucher_amount: this.declared_voucher_amount,
                        notes: this.notes,
                        bilties: this.rows,
                    }),
                });

                if (response.ok) {
                    const resData = await response.json();
                    if (resData.status) {
                        this.code = resData.data.code;
                        this.lastSavedTime = resData.data.saved_at || new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
                        this.autosaveStatus = 'saved';
                        this.hasUnsavedChanges = false;
                    } else {
                        this.autosaveStatus = 'error';
                    }
                } else {
                    this.autosaveStatus = 'error';
                }
            } catch (err) {
                console.warn('Autosave sync failed:', err);
                this.autosaveStatus = navigator.onLine ? 'error' : 'offline';
            } finally {
                this.isSaving = false;
            }
        },

        async manualSaveDraft() {
            await this.performAutosave();
            if (window.notify) {
                window.notify('success', this.code ? `Draft manifest ${this.code} saved successfully.` : 'Draft saved.');
            }
        },

        async finalizeManifest() {
            if (this.isFinalizing) return;

            // Validation checks
            if (!this.truck_id) {
                if (window.notify) {
                    window.notify('error', 'Please select an incoming truck.');
                }
                document.getElementById('truck_select')?.focus();
                return;
            }

            if (!this.challan_no || this.challan_no.trim() === '') {
                if (window.notify) {
                    window.notify('error', 'Please enter the Lahore challan number.');
                }
                document.getElementById('challan_no_input')?.focus();
                return;
            }

            // Filter out empty rows
            const validBilties = this.rows.filter(r => {
                return (r.manual_bilty_no && r.manual_bilty_no.trim() !== '') ||
                    (r.receiver_name && r.receiver_name.trim() !== '');
            });

            if (validBilties.length === 0) {
                if (window.notify) {
                    window.notify('error', 'Please enter at least one bilty record.');
                }
                return;
            }

            // Validate that all rows with a manual bilty no have item name & receiver
            for (let i = 0; i < validBilties.length; i++) {
                const b = validBilties[i];
                if (!b.manual_bilty_no || b.manual_bilty_no.trim() === '') {
                    if (window.notify) {
                        window.notify('error', `Bilty row #${i + 1} is missing Bilty #.`);
                    }
                    return;
                }
                if (!b.receiver_name || b.receiver_name.trim() === '') {
                    if (window.notify) {
                        window.notify('error', `Bilty #${b.manual_bilty_no} is missing Receiver Name.`);
                    }
                    return;
                }
                if (!b.item_name || b.item_name.trim() === '') {
                    if (window.notify) {
                        window.notify('error', `Bilty #${b.manual_bilty_no} is missing Item Description.`);
                    }
                    return;
                }
            }

            this.isFinalizing = true;

            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const storeUrl = typeof window.appUrl === 'function' ? window.appUrl('truck-arrivals') : '/truck-arrivals';
                const response = await fetch(storeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({
                        code: this.code,
                        truck_id: this.truck_id,
                        arrival_date: this.arrival_date,
                        origin_station: this.origin_station,
                        driver_name: this.driver_name,
                        driver_phone: this.driver_phone,
                        challan_no: this.challan_no,
                        declared_bilty_count: validBilties.length,
                        declared_voucher_amount: this.declared_voucher_amount || 0,
                        notes: this.notes,
                        bilties: validBilties,
                    }),
                });

                const data = await response.json();

                if (response.ok && data.status) {
                    // Clear local draft backup
                    localStorage.removeItem(this.localStorageKey);
                    if (window.notify) {
                        window.notify('success', data.message || 'Manifest finalized successfully!');
                    }
                    if (data.redirect_url) {
                        window.location.href = data.redirect_url;
                    }
                } else {
                    const errMsg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Failed to finalize manifest.');
                    if (window.notify) {
                        window.notify('error', errMsg);
                    }
                    this.isFinalizing = false;
                }
            } catch (err) {
                console.error('Finalize error:', err);
                if (window.notify) {
                    window.notify('error', 'Network error while finalizing manifest.');
                }
                this.isFinalizing = false;
            }
        },
    };
}
