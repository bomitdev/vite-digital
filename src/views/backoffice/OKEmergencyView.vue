<template>
  <div class="container-fluid py-3 px-3 px-md-4 ok-emg-page">
    <!-- Header & Breadcrumb -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
      <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1 small">
            <li class="breadcrumb-item">
              <router-link to="/home-backoffice" class="text-decoration-none">หน้าหลัก</router-link>
            </li>
            <li class="breadcrumb-item active">ตาราง OK Emergency (ห้องคลอด LR)</li>
          </ol>
        </nav>
        <h4 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
          <span class="badge bg-success-subtle text-success rounded-3 p-2">
            <i class="bi bi-bag-plus-fill fs-5"></i>
          </span>
          ตารางตรวจสอบยาและอุปกรณ์ฉุกเฉิน (OK Emergency)
        </h4>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" @click="$router.push('/home-backoffice')">
          <i class="bi bi-arrow-left me-1"></i> กลับหน้าเมนู
        </button>
      </div>
    </div>

    <!-- Period & Tab Switcher -->
    <div class="card border-0 shadow-sm rounded-4 mb-3 d-print-none">
      <div class="card-body py-2 px-3">
        <div class="row g-2 align-items-end">
          <div class="col-6 col-md-2">
            <label class="form-label small fw-bold mb-1">เดือน</label>
            <select class="form-select form-select-sm" v-model.number="selectedMonth" @change="fetchShiftLogs">
              <option v-for="(mName, idx) in months" :key="idx" :value="idx + 1">{{ mName }}</option>
            </select>
          </div>
          <div class="col-6 col-md-2">
            <label class="form-label small fw-bold mb-1">ปี พ.ศ.</label>
            <select class="form-select form-select-sm" v-model.number="selectedYear" @change="fetchShiftLogs">
              <option v-for="y in yearOptions" :key="y" :value="y">{{ y + 543 }}</option>
            </select>
          </div>
          <div class="col-12 col-md-8 d-flex flex-wrap justify-content-md-end gap-2">
            <div class="btn-group btn-group-sm" role="group">
              <button
                type="button"
                class="btn fw-semibold"
                :class="activeTab === 'shift' ? 'btn-success' : 'btn-outline-success bg-white'"
                @click="activeTab = 'shift'"
              >
                <i class="bi bi-check2-square me-1"></i> บันทึกรายเวร (ด / ช / บ)
              </button>
              <button
                type="button"
                class="btn fw-semibold"
                :class="activeTab === 'monthly' ? 'btn-success' : 'btn-outline-success bg-white'"
                @click="activeTab = 'monthly'"
              >
                <i class="bi bi-table me-1"></i> ตารางรายเดือน
              </button>
              <button
                type="button"
                class="btn fw-semibold"
                :class="activeTab === 'settings' ? 'btn-success' : 'btn-outline-success bg-white'"
                @click="activeTab = 'settings'"
              >
                <i class="bi bi-gear me-1"></i> ตั้งค่ารายการ ({{ items.length }})
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 1: Shift Checklist Entry -->
    <div v-if="activeTab === 'shift'" class="d-print-none">
      <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body py-2 px-3">
          <div class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
              <label class="form-label small fw-bold mb-1">วันที่ตรวจเช็ก</label>
              <input type="date" class="form-control form-control-sm" v-model="shiftFormDate" @change="syncShiftFormFromLogs" />
            </div>
            <div class="col-6 col-md-3">
              <label class="form-label small fw-bold mb-1">เวร</label>
              <div class="btn-group btn-group-sm w-100" role="group">
                <button
                  v-for="sh in shiftOptions"
                  :key="sh.code"
                  type="button"
                  class="btn fw-semibold"
                  :class="shiftFormCode === sh.code ? 'btn-primary' : 'btn-outline-primary bg-white'"
                  @click="selectShiftCode(sh.code)"
                >
                  {{ sh.code }} ({{ sh.label }})
                </button>
              </div>
            </div>
            <div class="col-12 col-md-3">
              <label class="form-label small fw-bold mb-1">ผู้ตรวจสอบ / ผู้บันทึก</label>
              <input type="text" class="form-control form-control-sm" v-model="shiftInspector" placeholder="ชื่อผู้ตรวจสอบ" />
            </div>
            <div class="col-12 col-md-4 d-flex flex-wrap justify-content-md-end gap-2">
              <button
                type="button"
                class="btn btn-outline-success btn-sm rounded-pill px-3 fw-semibold"
                @click="markAllOkAndSave"
                :disabled="savingShift || items.length === 0"
                title="ตั้งค่าครบตามจำนวนมาตรฐานทุกรายการและบันทึกทันที"
              >
                <i class="bi bi-check2-all me-1"></i> OK ครบทั้งหมด
              </button>
              <button
                type="button"
                class="btn btn-success btn-sm rounded-pill px-4 fw-semibold shadow-xs"
                @click="saveCurrentShift"
                :disabled="savingShift || items.length === 0"
              >
                <span v-if="savingShift" class="spinner-border spinner-border-sm me-1"></span>
                <i v-else class="bi bi-save me-1"></i> บันทึกเวร {{ shiftFormCode }}
              </button>
            </div>
          </div>

          <div
            v-if="currentShiftMeta"
            class="mt-2 pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-2 small text-success"
          >
            <div>
              <i class="bi bi-person-check-fill me-1"></i>
              <strong>ตรวจเช็กเวรนี้แล้ว</strong> โดย: <strong>{{ currentShiftMeta.inspector_name || 'ไม่ระบุชื่อ' }}</strong>
            </div>
            <div v-if="currentShiftMeta.updated_at" class="text-muted">
              อัปเดตล่าสุด: {{ currentShiftMeta.updated_at }}
            </div>
          </div>
        </div>
      </div>

      <!-- Items Checklist Table -->
      <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th width="50" class="text-center">#</th>
                  <th>รายการ</th>
                  <th width="100" class="text-center">จำนวนมาตรฐาน</th>
                  <th width="160" class="text-center">จำนวนที่มีจริง</th>
                  <th width="135" class="text-center">สถานะ</th>
                  <th width="145">วันหมดอายุ (ถ้ามี)</th>
                  <th width="200">หมายเหตุ</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="(item, idx) in items"
                  :key="item.id"
                  :class="{ 'table-danger-subtle': shiftEntries[item.id]?.status !== 'OK' || Number(shiftEntries[item.id]?.actual_qty) < Number(item.std_qty) }"
                >
                  <td class="text-center text-muted small">{{ idx + 1 }}</td>
                  <td class="fw-semibold text-dark">{{ item.item_name }}</td>
                  <td class="text-center fw-bold text-primary">{{ item.std_qty }}</td>
                  <td class="text-center">
                    <div class="d-inline-flex align-items-center gap-1" v-if="shiftEntries[item.id]">
                      <button
                        type="button"
                        class="btn btn-sm btn-outline-secondary px-2 py-0"
                        style="height: 28px"
                        @click="adjustQty(item, -1)"
                      >
                        <i class="bi bi-dash"></i>
                      </button>
                      <input
                        type="number"
                        min="0"
                        class="form-control form-control-sm text-center fw-bold"
                        style="width: 58px; height: 28px"
                        v-model.number="shiftEntries[item.id].actual_qty"
                        @change="onQtyChange(item)"
                      />
                      <button
                        type="button"
                        class="btn btn-sm btn-outline-secondary px-2 py-0"
                        style="height: 28px"
                        @click="adjustQty(item, 1)"
                      >
                        <i class="bi bi-plus"></i>
                      </button>
                    </div>
                  </td>
                  <td class="text-center" v-if="shiftEntries[item.id]">
                    <select
                      class="form-select form-select-sm fw-semibold"
                      :class="shiftEntries[item.id].status === 'OK' ? 'text-success border-success' : 'text-danger border-danger'"
                      v-model="shiftEntries[item.id].status"
                    >
                      <option value="OK">OK (ครบ)</option>
                      <option value="SHORT">ไม่ครบ / ใช้ไป</option>
                      <option value="EXPIRED">หมดอายุ</option>
                    </select>
                  </td>
                  <td v-if="shiftEntries[item.id]">
                    <input type="date" class="form-control form-control-sm" v-model="shiftEntries[item.id].exp_date" />
                  </td>
                  <td v-if="shiftEntries[item.id]">
                    <input type="text" class="form-control form-control-sm" v-model="shiftEntries[item.id].note" placeholder="หมายเหตุ..." />
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 2: Monthly Matrix Table -->
    <div v-else-if="activeTab === 'monthly'">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 d-print-none">
        <div class="small text-muted">
          <i class="bi bi-info-circle me-1 text-primary"></i>
          แสดงผล: <strong class="text-success">✓</strong> = ครบ (OK), <strong class="text-danger">ตัวเลข</strong> = จำนวนคงเหลือไม่ครบ, <strong class="text-warning-emphasis">EXP</strong> = หมดอายุ (คลิกที่ช่องเพื่อแก้ไข)
        </div>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-success btn-sm rounded-pill px-3" @click="exportMonthlyExcel">
            <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
          </button>
          <button type="button" class="btn btn-dark btn-sm rounded-pill px-3" @click="printMonthlyTable">
            <i class="bi bi-printer me-1"></i> พิมพ์ตาราง OK Emergency
          </button>
        </div>
      </div>

      <!-- Print Header -->
      <div class="d-none d-print-block text-center mb-2">
        <div class="fw-bold" style="font-size: 13pt">
          ตารางตรวจสอบยาและอุปกรณ์ฉุกเฉิน (OK Emergency) — ห้องคลอด (LR)
        </div>
        <div style="font-size: 11pt">
          ประจำเดือน {{ months[selectedMonth - 1] }} พ.ศ. {{ selectedYear + 543 }} โรงพยาบาลชานุมาน
        </div>
      </div>

      <div class="card border-0 shadow-sm rounded-4 overflow-hidden print-sheet">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0 ok-matrix">
              <thead class="table-light text-center">
                <tr>
                  <th rowspan="2" class="align-middle sticky-item text-start px-2" style="min-width: 210px">รายการ</th>
                  <th rowspan="2" class="align-middle sticky-qty" style="width: 48px">จำนวน</th>
                  <th v-for="d in daysInMonth" :key="'dh-' + d" colspan="3" class="py-1" style="font-size: 0.72rem">
                    {{ d }}
                  </th>
                </tr>
                <tr>
                  <template v-for="d in daysInMonth" :key="'sh-' + d">
                    <th class="shift-sub-th">ด</th>
                    <th class="shift-sub-th">ช</th>
                    <th class="shift-sub-th">บ</th>
                  </template>
                </tr>
              </thead>
              <tbody>
                <tr v-for="item in items" :key="'m-' + item.id">
                  <td class="px-2 sticky-item text-nowrap fw-medium" style="font-size: 0.75rem">{{ item.item_name }}</td>
                  <td class="text-center fw-bold text-primary sticky-qty" style="font-size: 0.75rem">{{ item.std_qty }}</td>
                  <template v-for="d in daysInMonth" :key="'mc-' + item.id + '-' + d">
                    <td
                      v-for="sh in ['ด', 'ช', 'บ']"
                      :key="'cell-' + item.id + '-' + d + '-' + sh"
                      class="text-center matrix-cell cursor-pointer"
                      :class="getCellClass(item, d, sh)"
                      @click="quickEditCell(item, d, sh)"
                      :title="getCellTooltip(item, d, sh)"
                    >
                      {{ formatCellDisplay(item, d, sh) }}
                    </td>
                  </template>
                </tr>
                <tr class="table-light">
                  <td class="fw-bold text-dark px-2 sticky-item" style="font-size: 0.75rem">ลงชื่อผู้ตรวจสอบ</td>
                  <td class="sticky-qty"></td>
                  <template v-for="d in daysInMonth" :key="'ins-' + d">
                    <td
                      v-for="sh in ['ด', 'ช', 'บ']"
                      :key="'ins-' + d + '-' + sh"
                      class="text-center text-primary fw-semibold"
                      style="font-size: 0.62rem; writing-mode: vertical-rl; text-orientation: mixed; padding: 3px 1px; max-height: 75px"
                      :title="getShiftInspectorFull(d, sh)"
                    >
                      {{ getShiftInspectorShort(d, sh) }}
                    </td>
                  </template>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 3: Item Settings -->
    <div v-else class="d-print-none">
      <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h5 class="fw-bold mb-0">ตั้งค่ารายการและจำนวนมาตรฐาน (OK Emergency)</h5>
            <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold" @click="openItemModal()">
              <i class="bi bi-plus-lg me-1"></i> เพิ่มรายการใหม่
            </button>
          </div>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th width="60" class="text-center">#</th>
                  <th>ชื่อรายการ</th>
                  <th width="140" class="text-center">จำนวนมาตรฐาน</th>
                  <th width="120" class="text-center">จัดการ</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(item, idx) in items" :key="'cfg-' + item.id">
                  <td class="text-center text-muted">{{ idx + 1 }}</td>
                  <td class="fw-semibold">{{ item.item_name }}</td>
                  <td class="text-center fw-bold text-primary">{{ item.std_qty }}</td>
                  <td class="text-center">
                    <div class="btn-group btn-group-sm">
                      <button type="button" class="btn btn-outline-primary" @click="openItemModal(item)"><i class="bi bi-pencil"></i></button>
                      <button type="button" class="btn btn-outline-danger" @click="deleteItem(item)"><i class="bi bi-trash"></i></button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Add/Edit Item -->
    <div v-if="showItemModal" class="modal fade show d-block modal-backdrop-custom">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header bg-primary text-white border-0 px-4 py-3">
            <h5 class="modal-title fw-bold">{{ itemForm.id ? 'แก้ไขรายการ' : 'เพิ่มรายการใหม่' }}</h5>
            <button type="button" class="btn-close btn-close-white" @click="showItemModal = false"></button>
          </div>
          <div class="modal-body p-4">
            <div class="mb-3">
              <label class="form-label small fw-bold">ชื่อรายการ *</label>
              <input type="text" class="form-control" v-model="itemForm.item_name" placeholder="เช่น Adrenaline 1:1000" />
            </div>
            <div>
              <label class="form-label small fw-bold">จำนวนมาตรฐาน *</label>
              <input type="number" min="0" class="form-control" v-model.number="itemForm.std_qty" />
            </div>
          </div>
          <div class="modal-footer border-top px-4 py-3">
            <button type="button" class="btn btn-light border rounded-pill px-4" @click="showItemModal = false">ยกเลิก</button>
            <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold" @click="saveItem">บันทึก</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import Swal from 'sweetalert2';
import * as XLSX from 'xlsx';

export default {
  name: 'OKEmergencyView',
  data() {
    const now = new Date();
    const yyyy = now.getFullYear();
    const mm = String(now.getMonth() + 1).padStart(2, '0');
    const dd = String(now.getDate()).padStart(2, '0');
    const h = now.getHours();
    const defaultShift = h >= 8 && h < 16 ? 'ช' : h >= 16 ? 'บ' : 'ด';

    return {
      activeTab: 'shift',
      savingShift: false,
      showItemModal: false,
      selectedMonth: now.getMonth() + 1,
      selectedYear: yyyy,
      shiftFormDate: `${yyyy}-${mm}-${dd}`,
      shiftFormCode: defaultShift,
      shiftInspector: localStorage.getItem('user_name') || '',
      items: [],
      shiftEntries: {},
      shiftLogsMap: {},
      itemForm: { id: 0, item_name: '', std_qty: 1 },
      shiftOptions: [
        { code: 'ด', label: 'ดึก' },
        { code: 'ช', label: 'เช้า' },
        { code: 'บ', label: 'บ่าย' }
      ],
      months: [
        'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
        'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'
      ]
    };
  },
  computed: {
    yearOptions() {
      const cur = new Date().getFullYear();
      return [cur - 2, cur - 1, cur, cur + 1];
    },
    daysInMonth() {
      const total = new Date(this.selectedYear, this.selectedMonth, 0).getDate();
      return Array.from({ length: total }, (_, i) => i + 1);
    },
    currentShiftMeta() {
      const prefix = `${this.shiftFormDate}|${this.shiftFormCode}|`;
      for (const [k, v] of Object.entries(this.shiftLogsMap)) {
        if (k.startsWith(prefix)) return v;
      }
      return null;
    }
  },
  async mounted() {
    const ok = await this.checkAccess();
    if (!ok) return;
    await this.fetchItems();
    await this.fetchShiftLogs();
  },
  methods: {
    async checkAccess() {
      try {
        const token = localStorage.getItem('user_token');
        if (!token) {
          this.$router.push('/login');
          return false;
        }
        const res = await axios.get('/api-hosoffice/get_profile.php', {
          headers: { Authorization: `Bearer ${token}` }
        });
        const perms = String(res.data?.access_user || '').split(':').map((p) => p.trim());
        if (perms.includes('administrator') || perms.includes('menu_ok_emergency')) {
          return true;
        }
        await Swal.fire('ไม่มีสิทธิ์เข้าถึง', 'คุณไม่มีสิทธิ์ใช้งานเมนูตาราง OK Emergency', 'warning');
        this.$router.push('/home-backoffice');
        return false;
      } catch {
        return true;
      }
    },
    async fetchItems() {
      try {
        const res = await axios.get('/api-digital/ok_emergency/api.php', { params: { action: 'items' } });
        if (res.data?.status === 'success') {
          this.items = res.data.data || [];
          this.syncShiftFormFromLogs();
        }
      } catch (e) {
        console.error(e);
      }
    },
    async fetchShiftLogs() {
      try {
        const res = await axios.get('/api-digital/ok_emergency/api.php', {
          params: {
            action: 'get_shift_logs',
            year: this.selectedYear,
            month: this.selectedMonth
          }
        });
        if (res.data?.status === 'success') {
          const map = {};
          for (const r of res.data.data || []) {
            const key = `${r.log_date}|${r.shift_code}|${r.item_id}`;
            map[key] = {
              actual_qty: Number(r.actual_qty || 0),
              status: r.status || 'OK',
              exp_date: r.exp_date || '',
              note: r.note || '',
              inspector_name: r.inspector_name || '',
              updated_at: r.updated_at || ''
            };
          }
          this.shiftLogsMap = map;
          this.syncShiftFormFromLogs();
        }
      } catch (e) {
        console.error(e);
      }
    },
    syncShiftFormFromLogs() {
      const entries = {};
      for (const item of this.items) {
        const key = `${this.shiftFormDate}|${this.shiftFormCode}|${item.id}`;
        const existing = this.shiftLogsMap[key];
        if (existing) {
          entries[item.id] = { ...existing };
        } else {
          const carried = item.current_qty !== null && item.current_qty !== undefined ? Number(item.current_qty) : Number(item.std_qty || 0);
          entries[item.id] = {
            actual_qty: carried,
            status: carried >= Number(item.std_qty || 0) ? 'OK' : 'SHORT',
            exp_date: '',
            note: ''
          };
        }
      }
      this.shiftEntries = entries;
    },
    selectShiftCode(code) {
      this.shiftFormCode = code;
      this.syncShiftFormFromLogs();
    },
    adjustQty(item, delta) {
      const entry = this.shiftEntries[item.id];
      if (!entry) return;
      entry.actual_qty = Math.max(0, Number(entry.actual_qty || 0) + delta);
      this.onQtyChange(item);
    },
    onQtyChange(item) {
      const entry = this.shiftEntries[item.id];
      if (!entry) return;
      if (entry.status !== 'EXPIRED') {
        entry.status = Number(entry.actual_qty) >= Number(item.std_qty) ? 'OK' : 'SHORT';
      }
    },
    async markAllOkAndSave() {
      for (const item of this.items) {
        if (!this.shiftEntries[item.id]) {
          this.shiftEntries[item.id] = { actual_qty: Number(item.std_qty), status: 'OK', exp_date: '', note: '' };
        } else {
          this.shiftEntries[item.id].actual_qty = Number(item.std_qty);
          this.shiftEntries[item.id].status = 'OK';
        }
      }
      await this.saveCurrentShift();
    },
    async saveCurrentShift() {
      if (!this.shiftFormDate) {
        Swal.fire('กรอกข้อมูลไม่ครบ', 'กรุณาระบุวันที่', 'warning');
        return;
      }
      this.savingShift = true;
      try {
        const payloadItems = this.items.map((item) => {
          const e = this.shiftEntries[item.id] || {};
          return {
            item_id: item.id,
            actual_qty: Math.max(0, Number(e.actual_qty ?? item.std_qty)),
            status: e.status || 'OK',
            exp_date: e.exp_date || '',
            note: String(e.note || '').trim()
          };
        });
        const res = await axios.post('/api-digital/ok_emergency/api.php', {
          action: 'save_shift_logs',
          log_date: this.shiftFormDate,
          shift_code: this.shiftFormCode,
          inspector_name: this.shiftInspector.trim(),
          items: payloadItems
        });
        if (res.data?.status === 'success') {
          await Promise.all([this.fetchItems(), this.fetchShiftLogs()]);
          Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: `บันทึกเวร ${this.shiftFormCode} เรียบร้อยแล้ว`,
            showConfirmButton: false,
            timer: 1600
          });
        } else {
          Swal.fire('ไม่สำเร็จ', res.data?.message || 'บันทึกไม่สำเร็จ', 'error');
        }
      } catch (e) {
        console.error(e);
        Swal.fire('ข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
      } finally {
        this.savingShift = false;
      }
    },
    dateKeyForDay(day) {
      const mm = String(this.selectedMonth).padStart(2, '0');
      const dd = String(day).padStart(2, '0');
      return `${this.selectedYear}-${mm}-${dd}`;
    },
    getCellEntry(itemId, day, shiftCode) {
      return this.shiftLogsMap[`${this.dateKeyForDay(day)}|${shiftCode}|${itemId}`] || null;
    },
    formatCellDisplay(item, day, shiftCode) {
      const e = this.getCellEntry(item.id, day, shiftCode);
      if (!e) return '';
      if (e.status === 'EXPIRED') return 'EXP';
      if (e.status === 'OK' && e.actual_qty >= Number(item.std_qty)) return '✓';
      return String(e.actual_qty);
    },
    getCellClass(item, day, shiftCode) {
      const e = this.getCellEntry(item.id, day, shiftCode);
      if (!e) return '';
      if (e.status === 'EXPIRED') return 'bg-warning-subtle text-warning-emphasis fw-bold';
      if (e.status === 'OK' && e.actual_qty >= Number(item.std_qty)) return 'text-success fw-bold';
      return 'has-error-cell';
    },
    getCellTooltip(item, day, shiftCode) {
      const e = this.getCellEntry(item.id, day, shiftCode);
      const base = `${item.item_name} (มาตรฐาน ${item.std_qty}) | วันที่ ${day} เวร ${shiftCode}`;
      if (!e) return `${base} (ยังไม่ได้ตรวจ)`;
      const ins = e.inspector_name ? ` | ผู้ตรวจ: ${e.inspector_name}` : '';
      return `${base} | คงเหลือ ${e.actual_qty} (${e.status})${ins}`;
    },
    getShiftInspectorEntry(day, shiftCode) {
      const prefix = `${this.dateKeyForDay(day)}|${shiftCode}|`;
      for (const [k, v] of Object.entries(this.shiftLogsMap)) {
        if (k.startsWith(prefix) && v.inspector_name) return v;
      }
      return null;
    },
    getShiftInspectorShort(day, shiftCode) {
      const v = this.getShiftInspectorEntry(day, shiftCode);
      if (!v || !v.inspector_name) return '';
      const clean = v.inspector_name.replace(/^(นาย|นางสาว|นาง|น\.ส\.|พว\.|นพ\.|พญ\.)\s*/i, '').trim();
      return clean.split(/\s+/)[0] || clean;
    },
    getShiftInspectorFull(day, shiftCode) {
      const v = this.getShiftInspectorEntry(day, shiftCode);
      if (!v) return `วันที่ ${day} เวร ${shiftCode}: ยังไม่บันทึก`;
      return `วันที่ ${day} เวร ${shiftCode} | ผู้ตรวจ: ${v.inspector_name || '-'}${v.updated_at ? ' (' + v.updated_at + ')' : ''}`;
    },
    async quickEditCell(item, day, shiftCode) {
      const e = this.getCellEntry(item.id, day, shiftCode);
      const current = e ? e.actual_qty : Number(item.std_qty);
      const res = await Swal.fire({
        title: `${item.item_name}`,
        text: `มาตรฐาน ${item.std_qty} | วันที่ ${day} ${this.months[this.selectedMonth - 1]} ${this.selectedYear + 543} (เวร ${shiftCode})`,
        input: 'number',
        inputValue: current,
        inputAttributes: { min: 0, step: 1 },
        showCancelButton: true,
        confirmButtonText: 'บันทึก',
        cancelButtonText: 'ยกเลิก'
      });
      if (!res.isConfirmed) return;
      const nextQty = Math.max(0, parseInt(res.value || '0', 10) || 0);
      const nextStatus = nextQty >= Number(item.std_qty) ? 'OK' : 'SHORT';
      await axios.post('/api-digital/ok_emergency/api.php', {
        action: 'save_cell_log',
        log_date: this.dateKeyForDay(day),
        shift_code: shiftCode,
        item_id: item.id,
        actual_qty: nextQty,
        status: nextStatus,
        inspector_name: this.shiftInspector.trim()
      });
      await this.fetchShiftLogs();
    },
    openItemModal(item = null) {
      this.itemForm = item ? { id: item.id, item_name: item.item_name, std_qty: item.std_qty } : { id: 0, item_name: '', std_qty: 1 };
      this.showItemModal = true;
    },
    async saveItem() {
      if (!this.itemForm.item_name.trim()) {
        Swal.fire('กรอกข้อมูลไม่ครบ', 'กรุณาระบุชื่อรายการ', 'warning');
        return;
      }
      const res = await axios.post('/api-digital/ok_emergency/api.php', {
        action: 'save_item',
        ...this.itemForm
      });
      if (res.data?.status === 'success') {
        this.showItemModal = false;
        await this.fetchItems();
      }
    },
    async deleteItem(item) {
      const cf = await Swal.fire({
        title: 'ยืนยันการลบ?',
        text: `ต้องการลบ "${item.item_name}" ใช่หรือไม่`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'ลบรายการ',
        cancelButtonText: 'ยกเลิก'
      });
      if (!cf.isConfirmed) return;
      await axios.post('/api-digital/ok_emergency/api.php', { action: 'delete_item', id: item.id });
      await this.fetchItems();
    },
    printMonthlyTable() {
      window.print();
    },
    exportMonthlyExcel() {
      const rows = this.items.map((it) => {
        const obj = {
          'รายการ': it.item_name,
          'จำนวนมาตรฐาน': it.std_qty
        };
        for (const d of this.daysInMonth) {
          for (const sh of ['ด', 'ช', 'บ']) {
            obj[`${d}-${sh}`] = this.formatCellDisplay(it, d, sh) || '';
          }
        }
        return obj;
      });
      const ws = XLSX.utils.json_to_sheet(rows);
      const wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, 'OK_Emergency');
      XLSX.writeFile(wb, `OK_Emergency_${this.selectedYear + 543}_${this.selectedMonth}.xlsx`);
    }
  }
};
</script>

<style scoped>
.modal-backdrop-custom {
  background: rgba(15, 23, 42, 0.55);
  backdrop-filter: blur(2px);
}
.table-danger-subtle {
  background-color: #fff5f5 !important;
}
.ok-matrix .sticky-item {
  position: sticky;
  left: 0;
  background: #fff;
  z-index: 2;
}
.ok-matrix .sticky-qty {
  position: sticky;
  left: 210px;
  background: #fff;
  z-index: 2;
  border-right: 2px solid #dee2e6;
}
.ok-matrix thead .sticky-item,
.ok-matrix thead .sticky-qty {
  background: #f8f9fa;
  z-index: 3;
}
.shift-sub-th {
  font-size: 0.65rem;
  padding: 1px 2px !important;
  min-width: 18px;
}
.matrix-cell {
  font-size: 0.72rem;
  padding: 2px 1px !important;
  min-width: 18px;
}
.matrix-cell:hover {
  background-color: #f1f5f9;
}
.has-error-cell {
  background-color: #fee2e2 !important;
  color: #dc2626 !important;
  font-weight: 700;
}
.cursor-pointer {
  cursor: pointer;
}
@media print {
  @page {
    size: A4 landscape;
    margin: 8mm;
  }
  .ok-emg-page {
    padding: 0 !important;
  }
  .ok-matrix .sticky-item,
  .ok-matrix .sticky-qty {
    position: static;
  }
  .ok-matrix {
    font-size: 7pt !important;
  }
  .shift-sub-th,
  .matrix-cell {
    min-width: 11px !important;
    font-size: 6.5pt !important;
    padding: 1px !important;
  }
}
</style>

