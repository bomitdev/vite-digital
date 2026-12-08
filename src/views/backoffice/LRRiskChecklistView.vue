<template>
  <div class="container-fluid py-3 px-3 px-md-4 lr-risk-page">
    <!-- Header & Breadcrumb -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
      <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1 small">
            <li class="breadcrumb-item">
              <router-link to="/home-backoffice" class="text-decoration-none">หน้าหลัก</router-link>
            </li>
            <li class="breadcrumb-item active">รายการตรวจสอบความเสี่ยงในหน่วยงานห้องคลอด (FM-LR-133)</li>
          </ol>
        </nav>
        <h4 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
          <span class="badge bg-info-subtle text-info-emphasis rounded-3 p-2">
            <i class="bi bi-shield-check fs-5"></i>
          </span>
          รายการตรวจสอบความเสี่ยงในหน่วยงานห้องคลอด (FM-LR-133)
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
                :class="activeTab === 'shift' ? 'btn-primary' : 'btn-outline-primary bg-white'"
                @click="activeTab = 'shift'"
              >
                <i class="bi bi-check2-square me-1"></i> บันทึกรายเวร (ด / ช / บ)
              </button>
              <button
                type="button"
                class="btn fw-semibold"
                :class="activeTab === 'monthly' ? 'btn-primary' : 'btn-outline-primary bg-white'"
                @click="activeTab = 'monthly'"
              >
                <i class="bi bi-table me-1"></i> ตารางรายเดือน (FM-LR-133)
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
              <label class="form-label small fw-bold mb-1">วันที่บันทึก</label>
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
                class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold"
                @click="markAllZeroAndSave"
                :disabled="savingShift"
                title="ใส่เครื่องหมาย - (ไม่มีความเสี่ยง) ให้ครบทุกข้อและบันทึกทันที"
              >
                <i class="bi bi-dash-circle me-1"></i> ไม่มีเหตุการณ์ทั้งหมด (-)
              </button>
              <button
                type="button"
                class="btn btn-success btn-sm rounded-pill px-4 fw-semibold shadow-xs"
                @click="saveCurrentShift"
                :disabled="savingShift"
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
              <strong>บันทึกเวรนี้แล้ว</strong> โดย: <strong>{{ currentShiftMeta.inspector_name || 'ไม่ระบุชื่อ' }}</strong>
            </div>
            <div v-if="currentShiftMeta.updated_at" class="text-muted">
              อัปเดตล่าสุด: {{ currentShiftMeta.updated_at }}
            </div>
          </div>
        </div>
      </div>

      <!-- Risk Items Table -->
      <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th width="80" class="text-center">ระดับ RM</th>
                  <th>รายการความเสี่ยง</th>
                  <th width="230" class="text-center">จำนวนในเวร {{ shiftFormCode }} (ไม่มี = -)</th>
                  <th width="250">หมายเหตุ / ระบุเพิ่มเติม</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="row in riskItems"
                  :key="row.code"
                  :class="{ 'table-danger-subtle': Number(shiftCounts[row.code]) > 0 }"
                >
                  <td class="text-center">
                    <span v-if="row.rm" class="badge rounded-pill px-2" :class="rmBadgeClass(row.rm)">
                      {{ row.rm }}
                    </span>
                    <span v-else class="text-muted small">-</span>
                  </td>
                  <td class="fw-medium text-dark">{{ row.label }}</td>
                  <td class="text-center">
                    <div class="d-inline-flex align-items-center gap-1">
                      <button
                        type="button"
                        class="btn btn-sm px-2 py-0 fw-bold"
                        style="height: 28px; min-width: 44px"
                        :class="Number(shiftCounts[row.code] || 0) === 0 ? 'btn-secondary' : 'btn-outline-secondary'"
                        @click="setShiftItemCount(row.code, 0)"
                        title="ไม่มีความเสี่ยง (-)"
                      >
                        -
                      </button>
                      <button
                        type="button"
                        class="btn btn-sm btn-outline-danger px-2 py-0"
                        style="height: 28px"
                        @click="setShiftItemCount(row.code, Math.max(0, Number(shiftCounts[row.code] || 0) - 1))"
                      >
                        <i class="bi bi-dash"></i>
                      </button>
                      <input
                        type="number"
                        min="0"
                        class="form-control form-control-sm text-center fw-bold"
                        style="width: 58px; height: 28px"
                        :class="Number(shiftCounts[row.code] || 0) > 0 ? 'border-danger text-danger bg-white' : 'text-muted'"
                        v-model.number="shiftCounts[row.code]"
                      />
                      <button
                        type="button"
                        class="btn btn-sm btn-outline-danger px-2 py-0"
                        style="height: 28px"
                        @click="setShiftItemCount(row.code, Number(shiftCounts[row.code] || 0) + 1)"
                      >
                        <i class="bi bi-plus"></i>
                      </button>
                    </div>
                  </td>
                  <td>
                    <input
                      type="text"
                      class="form-control form-control-sm"
                      v-model="shiftNotes[row.code]"
                      :placeholder="row.code === 'OTHER' ? 'ระบุความเสี่ยงอื่นๆ...' : 'รายละเอียด (ถ้ามี)'"
                    />
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 2: Monthly Matrix Table (FM-LR-133 Printable) -->
    <div v-else>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 d-print-none">
        <div class="small text-muted">
          <i class="bi bi-info-circle me-1 text-primary"></i>
          แสดงผล: <strong>-</strong> = ไม่มีความเสี่ยง, <strong class="text-danger">ตัวเลข</strong> = จำนวนที่พบ (คลิกที่ช่องเพื่อแก้ไขจำนวนได้ทันที)
        </div>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-success btn-sm rounded-pill px-3" @click="exportMonthlyExcel">
            <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
          </button>
          <button type="button" class="btn btn-dark btn-sm rounded-pill px-3" @click="printMonthlyTable">
            <i class="bi bi-printer me-1"></i> พิมพ์แบบฟอร์ม (FM-LR-133)
          </button>
        </div>
      </div>

      <!-- Print Header -->
      <div class="d-none d-print-block text-center mb-2 position-relative">
        <div class="fw-bold" style="font-size: 13pt">
          รายการตรวจสอบความเสี่ยงในหน่วยงานห้องคลอด ประจำเดือน {{ months[selectedMonth - 1] }} พ.ศ. {{ selectedYear + 543 }}
        </div>
        <div class="position-absolute top-0 end-0 small fw-bold">FM-LR-133</div>
      </div>

      <div class="card border-0 shadow-sm rounded-4 overflow-hidden print-sheet">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0 lr-risk-matrix">
              <thead class="table-light text-center">
                <tr>
                  <th rowspan="2" class="align-middle sticky-rm" style="width: 48px">ระดับ RM</th>
                  <th rowspan="2" class="align-middle sticky-item text-start px-2" style="min-width: 260px">รายการความเสี่ยง</th>
                  <th v-for="d in daysInMonth" :key="'dh-' + d" colspan="3" class="py-1" style="font-size: 0.72rem">
                    {{ d }}
                  </th>
                  <th rowspan="2" class="align-middle" style="width: 44px">รวม</th>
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
                <tr v-for="row in riskItems" :key="'m-' + row.code">
                  <td class="text-center sticky-rm" style="font-size: 0.72rem">
                    <span v-if="row.rm" class="badge rounded-pill px-1" :class="rmBadgeClass(row.rm)">{{ row.rm }}</span>
                  </td>
                  <td class="px-2 sticky-item text-nowrap" style="font-size: 0.75rem">{{ row.label }}</td>
                  <template v-for="d in daysInMonth" :key="'mc-' + row.code + '-' + d">
                    <td
                      v-for="sh in ['ด', 'ช', 'บ']"
                      :key="'cell-' + row.code + '-' + d + '-' + sh"
                      class="text-center matrix-cell cursor-pointer"
                      :class="{ 'has-error-cell': getCellValue(row.code, d, sh) > 0 }"
                      @click="quickEditCell(row, d, sh)"
                      :title="getCellTooltip(row, d, sh)"
                    >
                      {{ formatCellDisplay(row.code, d, sh) }}
                    </td>
                  </template>
                  <td class="text-center fw-bold" :class="getRowMonthlyTotal(row.code) > 0 ? 'text-danger' : 'text-muted'">
                    {{ getRowMonthlyTotal(row.code) > 0 ? getRowMonthlyTotal(row.code) : '-' }}
                  </td>
                </tr>
                <tr class="table-light">
                  <td class="sticky-rm"></td>
                  <td class="fw-bold text-dark px-2 sticky-item" style="font-size: 0.75rem">ลงชื่อผู้ตรวจสอบ</td>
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
                  <td></td>
                </tr>
              </tbody>
            </table>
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

const RISK_ITEMS = [
  { code: '1', rm: 'B', label: '1. เขียนใบแจ้งเกิดผิด (ยังไม่ได้ print)' },
  { code: '2', rm: 'B', label: '2. Print หนังสือรับรองการเกิดผิด' },
  { code: '3', rm: 'B', label: '3. นัดตรวจหลังคลอดผิด/นัดหมายผู้ป่วยผิดพลาด' },
  { code: '4', rm: 'B', label: '4. อุปกรณ์ไม่พร้อมใช้งาน' },
  { code: '5', rm: 'B', label: '5. พบของ Expiry ในหน่วยงาน' },
  { code: '6', rm: 'B', label: '6. ลืมทิ้งรก (หลังคลอด)' },
  { code: '7', rm: 'B', label: '7. ขวดยา(ชนิดฉีด)แตกขณะกำลังเปิดใช้งาน' },
  { code: '8', rm: 'B', label: '8. บันทึกเวชระเบียนไม่สมบูรณ์' },
  { code: '9', rm: 'C', label: '9. ให้หนังสือรับรองการเกิดผิดคน' },
  { code: '10', rm: 'C', label: '10. นัดฉีดวัคซีนผิดพลาด' },
  { code: '11', rm: 'C', label: '11. เจาะเลือดผิดคน/ผิดเวลา/เจาะผิด tube' },
  { code: '12', rm: 'D', label: '12. คลอดบนเตียง' },
  { code: '13', rm: 'D', label: '13. ไม่ได้รับการตรวจพิเศษแม้มีข้อบ่งชี้' },
  { code: '14', rm: 'D', label: '14. ประเมินอาการให้แพทย์ทราบไม่ครอบคลุม' },
  { code: '15', rm: 'D', label: '15. เป็นลมในห้องน้ำ' },
  { code: '16', rm: 'D', label: '16. รกไม่ลอกตัว/รกค้างหลังคลอด' },
  { code: '17', rm: 'D', label: '17. ลืมอุปกรณ์หลังเย็บแผล' },
  { code: '18', rm: 'D', label: '18. สิ่งคัดหลั่งกระเด็นเข้าตา/จมูก/ปาก' },
  { code: '19', rm: 'D', label: '19. เข็มทิ่มตำมือเจ้าหน้าที่' },
  { code: '20', rm: 'D', label: '20. มารดา/ทารก ตกเตียง' },
  { code: '21', rm: 'D', label: '21. ทำเด็กหลุดมือขณะอาบน้ำ' },
  { code: '22', rm: 'D', label: '22. น้ำร้อนลวกทารกขณะอาบน้ำ' },
  { code: '23', rm: 'D', label: '23. Medication Error' },
  { code: '24', rm: 'E', label: '24. ตกเลือดหลังคลอด' },
  { code: '25', rm: 'E', label: '25. ปากมดลูกฉีกขาดจากการคลอด' },
  { code: '26', rm: 'E', label: '26. ทารกได้รับอุบัติเหตุจากการคลอด' },
  { code: '27', rm: 'E', label: '27. บอกเพศบุตรผิด/ให้บุตรผิดคน' },
  { code: '28', rm: 'E', label: '28. คลอดบนรถระหว่างทางที่ refer' },
  { code: '29', rm: 'E', label: '29. แผลฝีเย็บฉีกขาดเพิ่มจากการคลอด' },
  { code: '30', rm: 'F', label: '30. ภาวะ birth asphyxia ขณะคลอด' },
  { code: '31', rm: 'F', label: '31. ติดเชื้อที่แผลฝีเย็บ' },
  { code: '32', rm: 'F', label: '32. ติดเชื้อในทารกแรกเกิด' },
  { code: '33', rm: 'F', label: '33. แผลฝีเย็บแยกหลังคลอด/Hematoma' },
  { code: '34', rm: 'G', label: '34. ไฟฟ้ารั่วช็อต' },
  { code: '35', rm: 'I', label: '35. เด็กแรกเกิดเสียชีวิตจากการคลอด' },
  { code: 'OTHER', rm: '', label: 'ความเสี่ยงอื่นๆ ระบุ......................' }
];

export default {
  name: 'LRRiskChecklistView',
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
      selectedMonth: now.getMonth() + 1,
      selectedYear: yyyy,
      shiftFormDate: `${yyyy}-${mm}-${dd}`,
      shiftFormCode: defaultShift,
      shiftInspector: localStorage.getItem('user_name') || '',
      shiftCounts: {},
      shiftNotes: {},
      shiftLogsMap: {},
      riskItems: RISK_ITEMS,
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
    this.initShiftFormEmpty();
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
        if (perms.includes('administrator') || perms.includes('menu_lr_risk')) {
          return true;
        }
        await Swal.fire('ไม่มีสิทธิ์เข้าถึง', 'คุณไม่มีสิทธิ์ใช้งานเมนูตรวจสอบความเสี่ยงห้องคลอด (LR)', 'warning');
        this.$router.push('/home-backoffice');
        return false;
      } catch {
        return true;
      }
    },
    initShiftFormEmpty() {
      const counts = {};
      const notes = {};
      for (const it of this.riskItems) {
        counts[it.code] = 0;
        notes[it.code] = '';
      }
      this.shiftCounts = counts;
      this.shiftNotes = notes;
    },
    async fetchShiftLogs() {
      try {
        const res = await axios.get('/api-digital/lr_risk/api.php', {
          params: {
            action: 'get_shift_logs',
            year: this.selectedYear,
            month: this.selectedMonth
          }
        });
        if (res.data?.status === 'success') {
          const map = {};
          for (const r of res.data.data || []) {
            const key = `${r.log_date}|${r.shift_code}|${r.item_code}`;
            map[key] = {
              event_count: Number(r.event_count || 0),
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
      const counts = {};
      const notes = {};
      for (const it of this.riskItems) {
        const key = `${this.shiftFormDate}|${this.shiftFormCode}|${it.code}`;
        const existing = this.shiftLogsMap[key];
        counts[it.code] = existing ? existing.event_count : 0;
        notes[it.code] = existing ? existing.note : '';
      }
      this.shiftCounts = counts;
      this.shiftNotes = notes;
    },
    selectShiftCode(code) {
      this.shiftFormCode = code;
      this.syncShiftFormFromLogs();
    },
    setShiftItemCount(code, val) {
      this.shiftCounts[code] = Math.max(0, Number(val) || 0);
    },
    async markAllZeroAndSave() {
      for (const it of this.riskItems) {
        this.shiftCounts[it.code] = 0;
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
        const items = this.riskItems.map((it) => ({
          item_code: it.code,
          event_count: Math.max(0, Number(this.shiftCounts[it.code] || 0)),
          note: String(this.shiftNotes[it.code] || '').trim()
        }));
        const res = await axios.post('/api-digital/lr_risk/api.php', {
          action: 'save_shift_logs',
          log_date: this.shiftFormDate,
          shift_code: this.shiftFormCode,
          inspector_name: this.shiftInspector.trim(),
          items
        });
        if (res.data?.status === 'success') {
          await this.fetchShiftLogs();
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
    rmBadgeClass(rm) {
      if (['G', 'H', 'I'].includes(rm)) return 'bg-danger text-white';
      if (['E', 'F'].includes(rm)) return 'bg-warning text-dark';
      if (rm === 'D') return 'bg-info-subtle text-info-emphasis border border-info-subtle';
      return 'bg-light text-dark border';
    },
    dateKeyForDay(day) {
      const mm = String(this.selectedMonth).padStart(2, '0');
      const dd = String(day).padStart(2, '0');
      return `${this.selectedYear}-${mm}-${dd}`;
    },
    getCellEntry(itemCode, day, shiftCode) {
      return this.shiftLogsMap[`${this.dateKeyForDay(day)}|${shiftCode}|${itemCode}`] || null;
    },
    getCellValue(itemCode, day, shiftCode) {
      const e = this.getCellEntry(itemCode, day, shiftCode);
      return e ? e.event_count : 0;
    },
    formatCellDisplay(itemCode, day, shiftCode) {
      const e = this.getCellEntry(itemCode, day, shiftCode);
      if (!e) return '';
      return e.event_count > 0 ? String(e.event_count) : '-';
    },
    getCellTooltip(row, day, shiftCode) {
      const e = this.getCellEntry(row.code, day, shiftCode);
      const base = `${row.label} | วันที่ ${day} เวร ${shiftCode}`;
      if (!e) return `${base} (ยังไม่ได้บันทึก)`;
      const ins = e.inspector_name ? ` | ผู้บันทึก: ${e.inspector_name}` : '';
      const time = e.updated_at ? ` (${e.updated_at})` : '';
      return `${base}${ins}${time}`;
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
      return `วันที่ ${day} เวร ${shiftCode} | ผู้บันทึก: ${v.inspector_name || '-'}${v.updated_at ? ' (' + v.updated_at + ')' : ''}`;
    },
    getRowMonthlyTotal(itemCode) {
      let sum = 0;
      for (const d of this.daysInMonth) {
        for (const sh of ['ด', 'ช', 'บ']) {
          sum += this.getCellValue(itemCode, d, sh);
        }
      }
      return sum;
    },
    async quickEditCell(row, day, shiftCode) {
      const current = this.getCellValue(row.code, day, shiftCode);
      const res = await Swal.fire({
        title: `${row.label}`,
        text: `วันที่ ${day} ${this.months[this.selectedMonth - 1]} ${this.selectedYear + 543} (เวร ${shiftCode}) — ใส่ 0 เพื่อแสดง "-"`,
        input: 'number',
        inputValue: current,
        inputAttributes: { min: 0, step: 1 },
        showCancelButton: true,
        confirmButtonText: 'บันทึก',
        cancelButtonText: 'ยกเลิก'
      });
      if (!res.isConfirmed) return;
      const nextVal = Math.max(0, parseInt(res.value || '0', 10) || 0);
      try {
        await axios.post('/api-digital/lr_risk/api.php', {
          action: 'save_cell_log',
          log_date: this.dateKeyForDay(day),
          shift_code: shiftCode,
          item_code: row.code,
          event_count: nextVal,
          inspector_name: this.shiftInspector.trim()
        });
        await this.fetchShiftLogs();
      } catch (e) {
        console.error(e);
      }
    },
    printMonthlyTable() {
      window.print();
    },
    exportMonthlyExcel() {
      const rows = this.riskItems.map((it) => {
        const obj = {
          'ระดับ RM': it.rm || '-',
          'รายการความเสี่ยง': it.label
        };
        for (const d of this.daysInMonth) {
          for (const sh of ['ด', 'ช', 'บ']) {
            obj[`${d}-${sh}`] = this.formatCellDisplay(it.code, d, sh) || '';
          }
        }
        const total = this.getRowMonthlyTotal(it.code);
        obj['รวม'] = total > 0 ? total : '-';
        return obj;
      });
      const ws = XLSX.utils.json_to_sheet(rows);
      const wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, 'FM-LR-133');
      XLSX.writeFile(wb, `FM-LR-133_${this.selectedYear + 543}_${this.selectedMonth}.xlsx`);
    }
  }
};
</script>

<style scoped>
.table-danger-subtle {
  background-color: #fff5f5 !important;
}
.lr-risk-matrix .sticky-rm {
  position: sticky;
  left: 0;
  background: #fff;
  z-index: 2;
}
.lr-risk-matrix .sticky-item {
  position: sticky;
  left: 48px;
  background: #fff;
  z-index: 2;
  border-right: 2px solid #dee2e6;
}
.lr-risk-matrix thead .sticky-rm,
.lr-risk-matrix thead .sticky-item {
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
  .lr-risk-page {
    padding: 0 !important;
  }
  .lr-risk-matrix .sticky-rm,
  .lr-risk-matrix .sticky-item {
    position: static;
  }
  .lr-risk-matrix {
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

