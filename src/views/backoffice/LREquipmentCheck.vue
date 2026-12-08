<template>
  <div class="container-fluid py-3 px-3 px-md-4 lr-equip-page">
    <!-- Header & Breadcrumb -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
      <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1 small">
            <li class="breadcrumb-item">
              <router-link to="/home-backoffice" class="text-decoration-none">หน้าหลัก</router-link>
            </li>
            <li class="breadcrumb-item active">ตรวจเช็กอุปกรณ์ห้องคลอด (LR)</li>
          </ol>
        </nav>
        <h4 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
          <span class="badge bg-danger-subtle text-danger rounded-3 p-2">
            <i class="bi bi-heart-pulse-fill fs-5"></i>
          </span>
          ระบบตรวจเช็กอุปกรณ์การแพทย์ห้องคลอด (LR)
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
            <label class="form-label small fw-bold mb-1">เดือน (รายงานรายเดือน)</label>
            <select class="form-select form-select-sm" v-model.number="selectedMonth" @change="fetchMonthlyReport">
              <option v-for="(mName, idx) in months" :key="idx" :value="idx + 1">{{ mName }}</option>
            </select>
          </div>
          <div class="col-6 col-md-2">
            <label class="form-label small fw-bold mb-1">ปี พ.ศ.</label>
            <select class="form-select form-select-sm" v-model.number="selectedYear" @change="fetchMonthlyReport">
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
                @click="openMonthlyTab"
              >
                <i class="bi bi-table me-1"></i> ตารางรายเดือน (HA)
              </button>
              <button
                type="button"
                class="btn fw-semibold"
                :class="activeTab === 'settings' ? 'btn-primary' : 'btn-outline-primary bg-white'"
                @click="activeTab = 'settings'"
              >
                <i class="bi bi-gear me-1"></i> ตั้งค่ารายการ ({{ equipments.length }})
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
              <input type="date" class="form-control form-control-sm" v-model="checkDate" @change="fetchInit" />
            </div>
            <div class="col-6 col-md-3">
              <label class="form-label small fw-bold mb-1">เวร</label>
              <div class="btn-group btn-group-sm w-100" role="group">
                <button
                  v-for="sh in shiftOptions"
                  :key="sh.code"
                  type="button"
                  class="btn fw-semibold"
                  :class="shiftCode === sh.code ? 'btn-primary' : 'btn-outline-primary bg-white'"
                  @click="selectShiftCode(sh.code)"
                >
                  {{ sh.code }} ({{ sh.label }})
                </button>
              </div>
            </div>
            <div class="col-12 col-md-3">
              <label class="form-label small fw-bold mb-1">ผู้ตรวจสอบ / ผู้บันทึก</label>
              <input type="text" class="form-control form-control-sm" v-model="checkerName" placeholder="ชื่อผู้ตรวจสอบ" />
            </div>
            <div class="col-12 col-md-4 d-flex flex-wrap justify-content-md-end gap-2">
              <button
                type="button"
                class="btn btn-outline-success btn-sm rounded-pill px-3 fw-semibold"
                @click="markAllOkAndSave"
                :disabled="saving || equipments.length === 0"
                title="ตั้งค่าปกติ/ครบตามจำนวนมาตรฐานทุกรายการและบันทึกทันที"
              >
                <i class="bi bi-check2-all me-1"></i> OK ครบทั้งหมด
              </button>
              <button
                type="button"
                class="btn btn-success btn-sm rounded-pill px-4 fw-semibold shadow-xs"
                @click="saveBulkShift"
                :disabled="saving || equipments.length === 0"
              >
                <span v-if="saving" class="spinner-border spinner-border-sm me-1"></span>
                <i v-else class="bi bi-save me-1"></i> บันทึกเวร {{ shiftCode }}
              </button>
            </div>
          </div>

          <div
            v-if="currentShiftMeta"
            class="mt-2 pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-2 small text-success"
          >
            <div>
              <i class="bi bi-person-check-fill me-1"></i>
              <strong>ตรวจเช็กเวรนี้แล้ว</strong> โดย: <strong>{{ currentShiftMeta.checker_name || 'ไม่ระบุชื่อ' }}</strong>
            </div>
            <div v-if="currentShiftMeta.updated_at" class="text-muted">
              อัปเดตล่าสุด: {{ currentShiftMeta.updated_at }}
            </div>
          </div>
        </div>
      </div>

      <!-- Checklist Table -->
      <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th width="50" class="text-center">#</th>
                  <th>รายการอุปกรณ์ / ยา / สารน้ำ</th>
                  <th width="120" class="text-center">จำนวน / เกณฑ์</th>
                  <th width="180" class="text-center">จำนวนจริง / ค่าที่ตรวจ</th>
                  <th width="140" class="text-center">สถานะ</th>
                  <th width="220">หมายเหตุ</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="equipments.length === 0">
                  <td colspan="6" class="text-center py-5 text-muted">ยังไม่มีรายการอุปกรณ์</td>
                </tr>
                <tr
                  v-for="(eq, idx) in equipments"
                  :key="eq.id"
                  :class="{ 'table-danger-subtle': shiftEntries[eq.id]?.overall_status === 'ISSUE' }"
                >
                  <td class="text-center text-muted small">{{ idx + 1 }}</td>
                  <td>
                    <div class="fw-semibold text-dark">{{ eq.name }}</div>
                    <small class="text-muted">{{ eq.category }}</small>
                  </td>
                  <td class="text-center fw-bold text-primary">
                    {{ formatStandardLabel(eq) }}
                  </td>
                  <td class="text-center" v-if="shiftEntries[eq.id]">
                    <!-- STOCK -->
                    <div v-if="primaryItem(eq)?.check_type === 'STOCK'" class="d-inline-flex align-items-center gap-1">
                      <button
                        type="button"
                        class="btn btn-sm btn-outline-secondary px-2 py-0"
                        style="height: 28px"
                        @click="adjustStockQty(eq, -1)"
                      >
                        <i class="bi bi-dash"></i>
                      </button>
                      <input
                        type="number"
                        min="0"
                        class="form-control form-control-sm text-center fw-bold"
                        style="width: 58px; height: 28px"
                        v-model.number="shiftEntries[eq.id].remaining_qty"
                        @change="onStockQtyChange(eq)"
                      />
                      <button
                        type="button"
                        class="btn btn-sm btn-outline-secondary px-2 py-0"
                        style="height: 28px"
                        @click="adjustStockQty(eq, 1)"
                      >
                        <i class="bi bi-plus"></i>
                      </button>
                    </div>
                    <!-- NUMBER -->
                    <div v-else-if="primaryItem(eq)?.check_type === 'NUMBER'" class="input-group input-group-sm mx-auto" style="width: 130px">
                      <input
                        type="number"
                        step="0.1"
                        class="form-control text-center fw-bold"
                        v-model="shiftEntries[eq.id].measured_value"
                        @input="onNumberChange(eq)"
                        placeholder="กรอกค่า"
                      />
                      <span v-if="primaryItem(eq)?.unit_label" class="input-group-text">{{ primaryItem(eq).unit_label }}</span>
                    </div>
                    <!-- PASS_FAIL / TEXT -->
                    <div v-else class="btn-group btn-group-sm" role="group">
                      <button
                        type="button"
                        class="btn fw-semibold"
                        :class="shiftEntries[eq.id].overall_status === 'NORMAL' ? 'btn-success' : 'btn-outline-success bg-white'"
                        @click="setPassFail(eq, 'NORMAL')"
                      >
                        ✓ ปกติ
                      </button>
                      <button
                        type="button"
                        class="btn fw-semibold"
                        :class="shiftEntries[eq.id].overall_status === 'ISSUE' ? 'btn-danger' : 'btn-outline-danger bg-white'"
                        @click="setPassFail(eq, 'ISSUE')"
                      >
                        ✗ ไม่ปกติ
                      </button>
                    </div>
                  </td>
                  <td class="text-center" v-if="shiftEntries[eq.id]">
                    <select
                      class="form-select form-select-sm fw-semibold"
                      :class="shiftEntries[eq.id].overall_status === 'NORMAL' ? 'text-success border-success' : 'text-danger border-danger'"
                      v-model="shiftEntries[eq.id].overall_status"
                    >
                      <option value="NORMAL">OK / พร้อมใช้</option>
                      <option value="ISSUE">ไม่ครบ / ชำรุด</option>
                    </select>
                  </td>
                  <td v-if="shiftEntries[eq.id]">
                    <input type="text" class="form-control form-control-sm" v-model="shiftEntries[eq.id].note" placeholder="หมายเหตุ..." />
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
          แสดงผล: <strong class="text-success">✓</strong> = ปกติ/ครบ, <strong class="text-danger">✗</strong> = พบปัญหา/ไม่ครบ
        </div>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-success btn-sm rounded-pill px-3" @click="exportMonthlyExcel">
            <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
          </button>
          <button type="button" class="btn btn-dark btn-sm rounded-pill px-3" @click="printMonthlyTable">
            <i class="bi bi-printer me-1"></i> พิมพ์รายงานประจำเดือน (HA)
          </button>
        </div>
      </div>

      <!-- Print Header -->
      <div class="d-none d-print-block text-center mb-2">
        <div class="fw-bold" style="font-size: 13pt">
          ตารางตรวจเช็กอุปกรณ์การแพทย์ห้องคลอด (LR) ประจำเดือน {{ months[selectedMonth - 1] }} พ.ศ. {{ selectedYear + 543 }}
        </div>
        <div style="font-size: 11pt">โรงพยาบาลชานุมาน จังหวัดอำนาจเจริญ</div>
      </div>

      <div class="card border-0 shadow-sm rounded-4 overflow-hidden print-sheet">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0 lr-matrix">
              <thead class="table-light text-center">
                <tr>
                  <th rowspan="2" class="align-middle sticky-item text-start px-2" style="min-width: 210px">รายการ</th>
                  <th rowspan="2" class="align-middle sticky-qty" style="width: 68px">จำนวน/เกณฑ์</th>
                  <th v-for="d in monthlyDays" :key="'dh-' + d" colspan="3" class="py-1" style="font-size: 0.72rem">
                    {{ d }}
                  </th>
                </tr>
                <tr>
                  <template v-for="d in monthlyDays" :key="'sh-' + d">
                    <th class="shift-sub-th">ด</th>
                    <th class="shift-sub-th">ช</th>
                    <th class="shift-sub-th">บ</th>
                  </template>
                </tr>
              </thead>
              <tbody>
                <tr v-for="eq in monthlyEquipments" :key="'m-' + eq.id">
                  <td class="px-2 sticky-item text-nowrap fw-medium" style="font-size: 0.75rem">{{ eq.name }}</td>
                  <td class="text-center fw-bold text-primary sticky-qty" style="font-size: 0.72rem">{{ formatMonthlyTarget(eq) }}</td>
                  <template v-for="d in monthlyDays" :key="'mc-' + eq.id + '-' + d">
                    <td
                      v-for="sh in ['ด', 'ช', 'บ']"
                      :key="'cell-' + eq.id + '-' + d + '-' + sh"
                      class="text-center matrix-cell"
                      :class="getMonthlyCellClass(eq.id, d, sh)"
                      :title="getMonthlyCellTooltip(eq, d, sh)"
                    >
                      {{ getMonthlyCellSymbol(eq.id, d, sh) }}
                    </td>
                  </template>
                </tr>
                <tr class="table-light">
                  <td class="fw-bold text-dark px-2 sticky-item" style="font-size: 0.75rem">ลงชื่อผู้ตรวจสอบ</td>
                  <td class="sticky-qty"></td>
                  <template v-for="d in monthlyDays" :key="'ins-' + d">
                    <td
                      v-for="sh in ['ด', 'ช', 'บ']"
                      :key="'ins-' + d + '-' + sh"
                      class="text-center text-primary fw-semibold"
                      style="font-size: 0.62rem; writing-mode: vertical-rl; text-orientation: mixed; padding: 3px 1px; max-height: 75px"
                      :title="getMonthlyInspectorFull(d, sh)"
                    >
                      {{ getMonthlyInspectorShort(d, sh) }}
                    </td>
                  </template>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 3: Equipment Settings & Notify -->
    <div v-else class="d-print-none">
      <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body p-3">
          <div class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
              <label class="form-label small fw-bold mb-1">ช่องทางแจ้งเตือน MOPH Notify (เมื่อพบอุปกรณ์ชำรุด/ไม่ครบ)</label>
              <select class="form-select form-select-sm" v-model="notifyChannel">
                <option value="">-- ไม่ส่งแจ้งเตือน --</option>
                <option v-for="ch in notifyChannels" :key="ch.channel_code" :value="ch.channel_code">{{ ch.channel_name }}</option>
              </select>
            </div>
            <div class="col-12 col-md-3">
              <button type="button" class="btn btn-success btn-sm rounded-pill px-3 fw-semibold" @click="saveNotifySettings">
                <i class="bi bi-bell-fill me-1"></i> บันทึกช่องทางแจ้งเตือน
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h5 class="fw-bold mb-0">ตั้งค่ารายการอุปกรณ์ / ยา / สารน้ำ ({{ equipments.length }} รายการ)</h5>
            <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold" @click="openEquipModal()">
              <i class="bi bi-plus-lg me-1"></i> เพิ่มรายการใหม่
            </button>
          </div>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th width="80">รหัส</th>
                  <th>ชื่อรายการ</th>
                  <th>หมวดหมู่</th>
                  <th width="140" class="text-center">ประเภทการตรวจ</th>
                  <th width="140" class="text-center">จำนวน / เกณฑ์</th>
                  <th width="120" class="text-center">จัดการ</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="eq in equipments" :key="'cfg-' + eq.id">
                  <td><span class="badge bg-light text-dark border">{{ eq.code }}</span></td>
                  <td class="fw-semibold">{{ eq.name }}</td>
                  <td class="small text-muted">{{ eq.category }}</td>
                  <td class="text-center small">{{ primaryItem(eq)?.check_type || 'PASS_FAIL' }}</td>
                  <td class="text-center fw-bold text-primary">{{ formatStandardLabel(eq) }}</td>
                  <td class="text-center">
                    <div class="btn-group btn-group-sm">
                      <button type="button" class="btn btn-outline-primary" @click="openEquipModal(eq)"><i class="bi bi-pencil"></i></button>
                      <button type="button" class="btn btn-outline-danger" @click="deleteEquipment(eq)"><i class="bi bi-trash"></i></button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Add/Edit Equipment Item -->
    <div v-if="showEquipModal" class="modal fade show d-block modal-backdrop-custom">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header bg-primary text-white border-0 px-4 py-3">
            <h5 class="modal-title fw-bold">{{ equipForm.id ? 'แก้ไขรายการ' : 'เพิ่มรายการใหม่' }}</h5>
            <button type="button" class="btn-close btn-close-white" @click="showEquipModal = false"></button>
          </div>
          <div class="modal-body p-4">
            <div class="row g-3">
              <div class="col-4">
                <label class="form-label small fw-bold">รหัส *</label>
                <input type="text" class="form-control" v-model="equipForm.code" placeholder="LR-33" />
              </div>
              <div class="col-8">
                <label class="form-label small fw-bold">ชื่อรายการ *</label>
                <input type="text" class="form-control" v-model="equipForm.name" />
              </div>
              <div class="col-6">
                <label class="form-label small fw-bold">หมวดหมู่</label>
                <input type="text" class="form-control" v-model="equipForm.category" />
              </div>
              <div class="col-6">
                <label class="form-label small fw-bold">ประเภทการตรวจ</label>
                <select class="form-select" v-model="equipForm.check_type">
                  <option value="STOCK">นับจำนวน (STOCK)</option>
                  <option value="PASS_FAIL">ปกติ / ไม่ปกติ (PASS_FAIL)</option>
                  <option value="NUMBER">กรอกตัวเลข (NUMBER)</option>
                </select>
              </div>
              <div class="col-6" v-if="equipForm.check_type === 'STOCK'">
                <label class="form-label small fw-bold">จำนวนมาตรฐาน</label>
                <input type="number" min="0" class="form-control" v-model.number="equipForm.target_qty" />
              </div>
              <div class="col-6" v-if="equipForm.check_type !== 'PASS_FAIL'">
                <label class="form-label small fw-bold">หน่วย</label>
                <input type="text" class="form-control" v-model="equipForm.unit_label" placeholder="ชิ้น / ขวด / °C / %" />
              </div>
              <template v-if="equipForm.check_type === 'NUMBER'">
                <div class="col-6">
                  <label class="form-label small fw-bold">เกณฑ์ต่ำสุด (Min)</label>
                  <input type="number" step="0.1" class="form-control" v-model="equipForm.min_val" />
                </div>
                <div class="col-6">
                  <label class="form-label small fw-bold">เกณฑ์สูงสุด (Max)</label>
                  <input type="number" step="0.1" class="form-control" v-model="equipForm.max_val" />
                </div>
              </template>
            </div>
          </div>
          <div class="modal-footer border-top px-4 py-3">
            <button type="button" class="btn btn-light border rounded-pill px-4" @click="showEquipModal = false">ยกเลิก</button>
            <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold" @click="saveEquipment">บันทึก</button>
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
  name: 'LREquipmentCheck',
  data() {
    const now = new Date();
    const yyyy = now.getFullYear();
    const mm = String(now.getMonth() + 1).padStart(2, '0');
    const dd = String(now.getDate()).padStart(2, '0');
    const h = now.getHours();
    const defaultShift = h >= 8 && h < 16 ? 'ช' : h >= 16 ? 'บ' : 'ด';

    return {
      activeTab: 'shift',
      saving: false,
      showEquipModal: false,
      checkDate: `${yyyy}-${mm}-${dd}`,
      shiftCode: defaultShift,
      checkerName: localStorage.getItem('user_name') || '',
      selectedMonth: now.getMonth() + 1,
      selectedYear: yyyy,
      equipments: [],
      shiftEntries: {},
      notifyChannel: '',
      notifyChannels: [],
      monthlyDays: [],
      monthlyEquipments: [],
      monthlyMatrix: {},
      equipForm: {
        id: 0,
        item_id: 0,
        code: '',
        name: '',
        category: 'อุปกรณ์ทั่วไป',
        check_type: 'STOCK',
        target_qty: 1,
        unit_label: 'ชิ้น',
        min_val: '',
        max_val: ''
      },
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
    currentShiftMeta() {
      for (const eq of this.equipments) {
        if (eq.current_session) {
          return eq.current_session;
        }
      }
      return null;
    }
  },
  async mounted() {
    const ok = await this.checkAccess();
    if (!ok) return;
    await this.fetchInit();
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
        if (perms.includes('administrator') || perms.includes('menu_lr_equipment')) {
          return true;
        }
        await Swal.fire('ไม่มีสิทธิ์เข้าถึง', 'คุณไม่มีสิทธิ์ใช้งานเมนูเช็กอุปกรณ์ห้องคลอด (LR)', 'warning');
        this.$router.push('/home-backoffice');
        return false;
      } catch {
        return true;
      }
    },
    primaryItem(eq) {
      return (eq.items && eq.items[0]) || null;
    },
    formatStandardLabel(eq) {
      const it = this.primaryItem(eq);
      if (!it) return '-';
      if (it.check_type === 'STOCK') {
        const q = it.target_qty !== null && it.target_qty !== undefined ? Number(it.target_qty) : '-';
        return `${q} ${it.unit_label || ''}`.trim();
      }
      if (it.check_type === 'NUMBER') {
        if (it.min_val !== null && it.max_val !== null) return `${it.min_val}–${it.max_val} ${it.unit_label || ''}`.trim();
        if (it.min_val !== null) return `>= ${it.min_val} ${it.unit_label || ''}`.trim();
        return it.unit_label || 'ตัวเลข';
      }
      return '✓ ปกติ';
    },
    async fetchInit() {
      try {
        const res = await axios.get('/api-digital/lr_equipment/api.php', {
          params: { action: 'init', date: this.checkDate, shift_code: this.shiftCode }
        });
        if (res.data?.status === 'success') {
          this.equipments = res.data.equipments || [];
          this.notifyChannel = res.data.notify_channel || '';
          this.notifyChannels = res.data.notify_channels || [];
          this.syncShiftEntries();
        }
      } catch (e) {
        console.error(e);
      }
    },
    syncShiftEntries() {
      const entries = {};
      for (const eq of this.equipments) {
        const it = this.primaryItem(eq);
        const sess = eq.current_session;
        const det = sess && it ? sess.details?.[it.id] : null;
        if (sess) {
          entries[eq.id] = {
            overall_status: sess.overall_status || 'NORMAL',
            remaining_qty: det?.remaining_qty !== null && det?.remaining_qty !== undefined ? Number(det.remaining_qty) : Number(it?.target_qty ?? 0),
            measured_value: det?.measured_value ?? '',
            note: sess.note || ''
          };
        } else {
          const carriedQty =
            it?.current_qty !== null && it?.current_qty !== undefined
              ? Number(it.current_qty)
              : Number(it?.target_qty ?? 0);
          const isShort =
            it?.check_type === 'STOCK' &&
            it?.target_qty !== null &&
            it?.target_qty !== undefined &&
            carriedQty < Number(it.target_qty);
          entries[eq.id] = {
            overall_status: isShort ? 'ISSUE' : 'NORMAL',
            remaining_qty: it?.check_type === 'STOCK' ? carriedQty : null,
            measured_value: '',
            note: ''
          };
        }
      }
      this.shiftEntries = entries;
    },
    selectShiftCode(code) {
      this.shiftCode = code;
      this.fetchInit();
    },
    adjustStockQty(eq, delta) {
      const ent = this.shiftEntries[eq.id];
      if (!ent) return;
      ent.remaining_qty = Math.max(0, Number(ent.remaining_qty || 0) + delta);
      this.onStockQtyChange(eq);
    },
    onStockQtyChange(eq) {
      const ent = this.shiftEntries[eq.id];
      const it = this.primaryItem(eq);
      if (!ent || !it) return;
      if (it.target_qty !== null && it.target_qty !== undefined) {
        ent.overall_status = Number(ent.remaining_qty) >= Number(it.target_qty) ? 'NORMAL' : 'ISSUE';
      }
    },
    onNumberChange(eq) {
      const ent = this.shiftEntries[eq.id];
      const it = this.primaryItem(eq);
      if (!ent || !it) return;
      const val = Number(ent.measured_value);
      if (ent.measured_value === '' || Number.isNaN(val)) return;
      const minBad = it.min_val !== null && it.min_val !== '' && val < Number(it.min_val);
      const maxBad = it.max_val !== null && it.max_val !== '' && val > Number(it.max_val);
      ent.overall_status = minBad || maxBad ? 'ISSUE' : 'NORMAL';
    },
    setPassFail(eq, status) {
      if (this.shiftEntries[eq.id]) {
        this.shiftEntries[eq.id].overall_status = status;
      }
    },
    async markAllOkAndSave() {
      for (const eq of this.equipments) {
        const it = this.primaryItem(eq);
        const ent = this.shiftEntries[eq.id];
        if (!ent) continue;
        ent.overall_status = 'NORMAL';
        if (it?.check_type === 'STOCK') {
          ent.remaining_qty = Number(it.target_qty ?? 0);
        }
      }
      await this.saveBulkShift();
    },
    async saveBulkShift() {
      if (!this.checkDate || !this.checkerName.trim()) {
        Swal.fire('กรอกข้อมูลไม่ครบ', 'กรุณาระบุวันที่และชื่อผู้ตรวจสอบ', 'warning');
        return;
      }
      this.saving = true;
      try {
        const entries = this.equipments.map((eq) => {
          const it = this.primaryItem(eq);
          const ent = this.shiftEntries[eq.id] || {};
          const overall = ent.overall_status === 'ISSUE' ? 'ISSUE' : 'NORMAL';
          return {
            equipment_id: eq.id,
            item_id: it ? it.id : 0,
            overall_status: overall,
            item_status: overall === 'ISSUE' ? 'FAIL' : 'PASS',
            remaining_qty: it?.check_type === 'STOCK' ? ent.remaining_qty : null,
            measured_value: it?.check_type === 'NUMBER' ? ent.measured_value : '',
            note: String(ent.note || '').trim()
          };
        });
        const res = await axios.post('/api-digital/lr_equipment/api.php', {
          action: 'save_bulk_check',
          check_date: this.checkDate,
          shift_code: this.shiftCode,
          checker_name: this.checkerName.trim(),
          checker_id: localStorage.getItem('user_id') || null,
          entries
        });
        if (res.data?.status === 'success') {
          await this.fetchInit();
          Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: `บันทึกเวร ${this.shiftCode} เรียบร้อยแล้ว`,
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
        this.saving = false;
      }
    },
    async openMonthlyTab() {
      this.activeTab = 'monthly';
      await this.fetchMonthlyReport();
    },
    async fetchMonthlyReport() {
      try {
        const res = await axios.get('/api-digital/lr_equipment/api.php', {
          params: { action: 'monthly_report', year: this.selectedYear, month: this.selectedMonth }
        });
        if (res.data?.status === 'success') {
          const total = Number(res.data.days_in_month || 30);
          this.monthlyDays = Array.from({ length: total }, (_, i) => i + 1);
          this.monthlyEquipments = res.data.equipments || [];
          this.monthlyMatrix = res.data.matrix || {};
        }
      } catch (e) {
        console.error(e);
      }
    },
    formatMonthlyTarget(eq) {
      if (eq.check_type === 'STOCK' && eq.target_qty !== null) {
        return `${Number(eq.target_qty)} ${eq.unit_label || ''}`.trim();
      }
      if (eq.check_type === 'NUMBER') {
        if (eq.min_val !== null && eq.max_val !== null) return `${eq.min_val}–${eq.max_val} ${eq.unit_label || ''}`.trim();
        return eq.unit_label || '-';
      }
      return '✓';
    },
    getMonthlyCellSymbol(eqId, day, sh) {
      const cell = this.monthlyMatrix?.[eqId]?.[day]?.[sh];
      if (!cell) return '';
      return cell.status === 'NORMAL' ? '✓' : '✗';
    },
    getMonthlyCellClass(eqId, day, sh) {
      const cell = this.monthlyMatrix?.[eqId]?.[day]?.[sh];
      if (!cell) return '';
      return cell.status === 'NORMAL' ? 'text-success fw-bold' : 'has-error-cell';
    },
    getMonthlyCellTooltip(eq, day, sh) {
      const cell = this.monthlyMatrix?.[eq.id]?.[day]?.[sh];
      const base = `${eq.name} | วันที่ ${day} เวร ${sh}`;
      if (!cell) return `${base} (ยังไม่ได้ตรวจ)`;
      return `${base} | ${cell.status === 'NORMAL' ? 'ปกติ' : 'พบปัญหา'} | ผู้ตรวจ: ${cell.checker || '-'}`;
    },
    getMonthlyInspectorEntry(day, sh) {
      for (const eq of this.monthlyEquipments) {
        const cell = this.monthlyMatrix?.[eq.id]?.[day]?.[sh];
        if (cell && cell.checker) return cell;
      }
      return null;
    },
    getMonthlyInspectorShort(day, sh) {
      const cell = this.getMonthlyInspectorEntry(day, sh);
      if (!cell || !cell.checker) return '';
      const clean = cell.checker.replace(/^(นาย|นางสาว|นาง|น\.ส\.|พว\.|นพ\.|พญ\.)\s*/i, '').trim();
      return clean.split(/\s+/)[0] || clean;
    },
    getMonthlyInspectorFull(day, sh) {
      const cell = this.getMonthlyInspectorEntry(day, sh);
      if (!cell) return `วันที่ ${day} เวร ${sh}: ยังไม่บันทึก`;
      return `วันที่ ${day} เวร ${sh} | ผู้ตรวจ: ${cell.checker || '-'}${cell.updated_at ? ' (' + cell.updated_at + ')' : ''}`;
    },
    openEquipModal(eq = null) {
      if (eq) {
        const it = this.primaryItem(eq);
        this.equipForm = {
          id: eq.id,
          item_id: it ? it.id : 0,
          code: eq.code,
          name: eq.name,
          category: eq.category,
          check_type: it?.check_type || 'PASS_FAIL',
          target_qty: it?.target_qty !== null ? Number(it.target_qty) : 1,
          unit_label: it?.unit_label || '',
          min_val: it?.min_val ?? '',
          max_val: it?.max_val ?? ''
        };
      } else {
        const nextNum = this.equipments.length + 1;
        this.equipForm = {
          id: 0,
          item_id: 0,
          code: `LR-${String(nextNum).padStart(2, '0')}`,
          name: '',
          category: 'อุปกรณ์ทั่วไป',
          check_type: 'STOCK',
          target_qty: 1,
          unit_label: 'ชิ้น',
          min_val: '',
          max_val: ''
        };
      }
      this.showEquipModal = true;
    },
    async saveEquipment() {
      if (!this.equipForm.code.trim() || !this.equipForm.name.trim()) {
        Swal.fire('กรอกข้อมูลไม่ครบ', 'กรุณาระบุรหัสและชื่อรายการ', 'warning');
        return;
      }
      const res = await axios.post('/api-digital/lr_equipment/api.php', {
        action: 'save_equipment',
        id: this.equipForm.id,
        code: this.equipForm.code.trim(),
        name: this.equipForm.name.trim(),
        category: this.equipForm.category.trim() || 'อุปกรณ์ทั่วไป',
        frequency: 'SHIFT',
        location: 'ห้องคลอด (LR)',
        items: [
          {
            id: this.equipForm.item_id || 0,
            item_label: this.equipForm.name.trim(),
            check_type: this.equipForm.check_type,
            unit_label: this.equipForm.unit_label || '',
            target_qty: this.equipForm.check_type === 'STOCK' ? this.equipForm.target_qty : null,
            min_val: this.equipForm.check_type === 'NUMBER' ? this.equipForm.min_val : null,
            max_val: this.equipForm.check_type === 'NUMBER' ? this.equipForm.max_val : null
          }
        ]
      });
      if (res.data?.status === 'success') {
        this.showEquipModal = false;
        await this.fetchInit();
      }
    },
    async deleteEquipment(eq) {
      const cf = await Swal.fire({
        title: 'ยืนยันการลบ?',
        text: `ต้องการลบ "${eq.name}" ใช่หรือไม่`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'ลบรายการ',
        cancelButtonText: 'ยกเลิก'
      });
      if (!cf.isConfirmed) return;
      await axios.post('/api-digital/lr_equipment/api.php', { action: 'delete_equipment', id: eq.id });
      await this.fetchInit();
    },
    async saveNotifySettings() {
      await axios.post('/api-digital/lr_equipment/api.php', { action: 'save_settings', notify_channel: this.notifyChannel });
      Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'บันทึกช่องทางแจ้งเตือนแล้ว', showConfirmButton: false, timer: 1500 });
    },
    printMonthlyTable() {
      window.print();
    },
    exportMonthlyExcel() {
      const rows = this.monthlyEquipments.map((eq) => {
        const obj = {
          'รายการ': eq.name,
          'จำนวน/เกณฑ์': this.formatMonthlyTarget(eq)
        };
        for (const d of this.monthlyDays) {
          for (const sh of ['ด', 'ช', 'บ']) {
            obj[`${d}-${sh}`] = this.getMonthlyCellSymbol(eq.id, d, sh) || '';
          }
        }
        return obj;
      });
      const ws = XLSX.utils.json_to_sheet(rows);
      const wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, 'LR_Equipment');
      XLSX.writeFile(wb, `LR_Equipment_${this.selectedYear + 543}_${this.selectedMonth}.xlsx`);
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
.lr-matrix .sticky-item {
  position: sticky;
  left: 0;
  background: #fff;
  z-index: 2;
}
.lr-matrix .sticky-qty {
  position: sticky;
  left: 210px;
  background: #fff;
  z-index: 2;
  border-right: 2px solid #dee2e6;
}
.lr-matrix thead .sticky-item,
.lr-matrix thead .sticky-qty {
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
.has-error-cell {
  background-color: #fee2e2 !important;
  color: #dc2626 !important;
  font-weight: 700;
}
@media print {
  @page {
    size: A4 landscape;
    margin: 8mm;
  }
  .lr-equip-page {
    padding: 0 !important;
  }
  .lr-matrix .sticky-item,
  .lr-matrix .sticky-qty {
    position: static;
  }
  .lr-matrix {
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
