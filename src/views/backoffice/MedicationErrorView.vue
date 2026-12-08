<template>
  <div class="container-fluid py-3 px-3 px-md-4 med-error-page">
    <!-- Header & Breadcrumb -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
      <div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-1 small">
            <li class="breadcrumb-item">
              <router-link to="/home-backoffice" class="text-decoration-none">หน้าหลัก</router-link>
            </li>
            <li class="breadcrumb-item active">แบบฟอร์มบันทึกความคลาดเคลื่อนทางยา (Medication Error)</li>
          </ol>
        </nav>
        <h4 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
          <span class="badge bg-danger-subtle text-danger rounded-3 p-2">
            <i class="bi bi-capsule-pill fs-5"></i>
          </span>
          แบบฟอร์มบันทึกความคลาดเคลื่อนทางยา (Medication Error)
        </h4>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" @click="$router.push('/home-backoffice')">
          <i class="bi bi-arrow-left me-1"></i> กลับหน้าเมนู
        </button>
      </div>
    </div>

    <!-- Department & Period Selector Bar -->
    <div class="card border-0 shadow-sm rounded-4 mb-3 d-print-none">
      <div class="card-body py-2 px-3">
        <div class="row g-2 align-items-end">
          <div class="col-12 col-md-4">
            <label class="form-label small fw-bold mb-1">หน่วยงาน / แผนก</label>
            <input
              type="text"
              class="form-control form-control-sm"
              list="medErrDeptList"
              v-model="selectedDept"
              @change="onDeptOrPeriodChange"
              placeholder="ระบุหรือเลือกหน่วยงาน เช่น ห้องคลอด (LR)"
            />
            <datalist id="medErrDeptList">
              <option v-for="d in departments" :key="d.HR_DEPARTMENT_SUB_ID" :value="d.HR_DEPARTMENT_SUB_NAME"></option>
            </datalist>
          </div>
          <div class="col-6 col-md-2">
            <label class="form-label small fw-bold mb-1">เดือน</label>
            <select class="form-select form-select-sm" v-model.number="selectedMonth" @change="onDeptOrPeriodChange">
              <option v-for="(mName, idx) in months" :key="idx" :value="idx + 1">{{ mName }}</option>
            </select>
          </div>
          <div class="col-6 col-md-2">
            <label class="form-label small fw-bold mb-1">ปี พ.ศ.</label>
            <select class="form-select form-select-sm" v-model.number="selectedYear" @change="onDeptOrPeriodChange">
              <option v-for="y in yearOptions" :key="y" :value="y">{{ y + 543 }}</option>
            </select>
          </div>
          <div class="col-12 col-md-4 d-flex flex-wrap justify-content-md-end gap-2">
            <div class="btn-group btn-group-sm" role="group">
              <button
                type="button"
                class="btn fw-semibold"
                :class="activeTab === 'shift' ? 'btn-danger' : 'btn-outline-danger bg-white'"
                @click="activeTab = 'shift'"
              >
                <i class="bi bi-check2-square me-1"></i> บันทึกรายเวร
              </button>
              <button
                type="button"
                class="btn fw-semibold"
                :class="activeTab === 'monthly' ? 'btn-danger' : 'btn-outline-danger bg-white'"
                @click="activeTab = 'monthly'"
              >
                <i class="bi bi-table me-1"></i> ตารางรายเดือน
              </button>
              <button
                type="button"
                class="btn fw-semibold"
                :class="activeTab === 'incidents' ? 'btn-danger' : 'btn-outline-danger bg-white'"
                @click="activeTab = 'incidents'"
              >
                <i class="bi bi-journal-text me-1"></i> เหตุการณ์ละเอียด ({{ records.length }})
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 1: Daily Shift Checklist (ด / ช / บ) -->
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
                title="ใส่เครื่องหมาย - (ไม่มีเหตุการณ์) ให้ครบทุกข้อและบันทึกทันที"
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

      <!-- Checklist Table -->
      <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th width="70" class="text-center">ลำดับ</th>
                  <th>รายการความคลาดเคลื่อนทางยา</th>
                  <th width="230" class="text-center">จำนวนในเวร {{ shiftFormCode }} (ไม่มี = -)</th>
                  <th width="240">หมายเหตุ / รายละเอียด (ถ้ามี)</th>
                </tr>
              </thead>
              <tbody>
                <template v-for="row in checklistItems" :key="row.code">
                  <tr v-if="row.isHeader" class="table-secondary">
                    <td class="text-center fw-bold">{{ row.displayNo }}</td>
                    <td colspan="3" class="fw-bold text-dark">{{ row.label }}</td>
                  </tr>
                  <tr v-else :class="{ 'table-danger-subtle': Number(shiftCounts[row.code]) > 0 }">
                    <td class="text-center text-muted small">{{ row.displayNo }}</td>
                    <td :class="row.isSub ? 'ps-4 text-dark' : 'fw-medium text-dark'">
                      {{ row.label }}
                    </td>
                    <td class="text-center">
                      <div class="d-inline-flex align-items-center gap-1">
                        <button
                          type="button"
                          class="btn btn-sm px-2 py-0 fw-bold"
                          style="height: 28px; min-width: 44px"
                          :class="Number(shiftCounts[row.code] || 0) === 0 ? 'btn-secondary' : 'btn-outline-secondary'"
                          @click="setShiftItemCount(row.code, 0)"
                          title="ไม่มีเหตุการณ์ (-)"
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
                        placeholder="ระบุรายละเอียด (ถ้ามี)"
                      />
                    </td>
                  </tr>
                </template>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 2: Monthly Matrix Table (Printable Form) -->
    <div v-else-if="activeTab === 'monthly'">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 d-print-none">
        <div class="small text-muted">
          <i class="bi bi-info-circle me-1 text-primary"></i>
          แสดงผล: <strong>-</strong> = ไม่มีเหตุการณ์, <strong class="text-danger">ตัวเลข</strong> = จำนวนที่พบ (คลิกที่ช่องเพื่อแก้ไขจำนวนได้ทันที)
        </div>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-success btn-sm rounded-pill px-3" @click="exportMonthlyExcel">
            <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
          </button>
          <button type="button" class="btn btn-dark btn-sm rounded-pill px-3" @click="printMonthlyTable">
            <i class="bi bi-printer me-1"></i> พิมพ์แบบฟอร์มรายเดือน
          </button>
        </div>
      </div>

      <!-- Print Header -->
      <div class="d-none d-print-block text-center mb-2">
        <div class="fw-bold" style="font-size: 13pt">
          แบบฟอร์มบันทึกความคลาดเคลื่อนทางยา (Medication Error) — {{ selectedDept }}
        </div>
        <div style="font-size: 11pt">
          ประจำเดือน {{ months[selectedMonth - 1] }} พ.ศ. {{ selectedYear + 543 }} โรงพยาบาลชานุมาน
        </div>
      </div>

      <div class="card border-0 shadow-sm rounded-4 overflow-hidden print-sheet">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0 me-matrix-table">
              <thead class="table-light text-center">
                <tr>
                  <th rowspan="2" class="align-middle sticky-no" style="width: 42px">ลำดับ</th>
                  <th rowspan="2" class="align-middle sticky-item text-start px-2" style="min-width: 260px">รายการ</th>
                  <th v-for="d in daysInMonth" :key="'dh-' + d" colspan="3" class="py-1" style="font-size: 0.72rem">
                    {{ d }}
                  </th>
                  <th rowspan="2" class="align-middle" style="width: 46px">รวม</th>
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
                <template v-for="row in checklistItems" :key="'m-' + row.code">
                  <tr v-if="row.isHeader" class="table-secondary">
                    <td class="text-center fw-bold sticky-no">{{ row.displayNo }}</td>
                    <td class="fw-bold text-dark px-2 sticky-item">{{ row.label }}</td>
                    <td :colspan="daysInMonth.length * 3 + 1"></td>
                  </tr>
                  <tr v-else>
                    <td class="text-center text-muted sticky-no" style="font-size: 0.72rem">{{ row.displayNo }}</td>
                    <td class="px-2 sticky-item text-nowrap" :class="{ 'ps-4': row.isSub }" style="font-size: 0.75rem">
                      {{ row.label }}
                    </td>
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
                </template>
                <tr class="table-light">
                  <td class="text-center fw-bold sticky-no"></td>
                  <td class="fw-bold text-dark px-2 sticky-item" style="font-size: 0.75rem">ลงชื่อผู้ตรวจสอบ / ผู้บันทึก</td>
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

    <!-- TAB 3: Detailed Incident Records (A–I) -->
    <div v-else>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
        <div class="d-flex flex-wrap gap-2 align-items-center">
          <select class="form-select form-select-sm" style="width: 210px" v-model="filterErrorType" @change="fetchRecords">
            <option value="">ทุกประเภทความคลาดเคลื่อน</option>
            <option v-for="et in errorTypes" :key="et" :value="et">{{ et }}</option>
          </select>
          <select class="form-select form-select-sm" style="width: 140px" v-model="filterSeverity" @change="fetchRecords">
            <option value="">ทุกระดับ (A–I)</option>
            <option v-for="sev in severityOptions" :key="sev.code" :value="sev.code">ระดับ {{ sev.code }}</option>
          </select>
          <div class="input-group input-group-sm" style="width: 240px">
            <input type="text" class="form-control" v-model="filterSearch" placeholder="ค้นหา ชื่อยา / HN / หน่วยงาน..." @keyup.enter="fetchRecords" />
            <button class="btn btn-primary" type="button" @click="fetchRecords"><i class="bi bi-search"></i></button>
          </div>
        </div>
        <button type="button" class="btn btn-danger btn-sm rounded-pill px-3 fw-semibold" @click="openFormModal()">
          <i class="bi bi-plus-lg me-1"></i> บันทึกเหตุการณ์ละเอียด (A–I)
        </button>
      </div>

      <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th width="50" class="text-center">#</th>
                  <th width="120">วันที่ / เวร</th>
                  <th width="160">หน่วยงาน</th>
                  <th width="160">ประเภท</th>
                  <th width="85" class="text-center">ระดับ</th>
                  <th width="160">ชื่อยา / HAD</th>
                  <th>รายละเอียด & การแก้ไข</th>
                  <th width="130">ผู้รายงาน</th>
                  <th width="100" class="text-center">จัดการ</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="records.length === 0">
                  <td colspan="9" class="text-center py-4 text-muted">ยังไม่มีบันทึกเหตุการณ์ละเอียดในเดือนนี้</td>
                </tr>
                <tr v-for="(rec, idx) in records" :key="rec.id">
                  <td class="text-center text-muted">{{ idx + 1 }}</td>
                  <td>
                    <div class="fw-semibold text-nowrap">{{ formatThaiDate(rec.incident_date) }}</div>
                    <div class="small text-muted">เวร {{ rec.shift_code || '-' }}</div>
                  </td>
                  <td>
                    <div class="fw-semibold">{{ rec.department_name }}</div>
                    <small v-if="rec.hn" class="text-muted">HN: {{ rec.hn }}</small>
                  </td>
                  <td><span class="badge bg-light text-dark border fw-normal text-wrap text-start">{{ rec.error_type }}</span></td>
                  <td class="text-center">
                    <span class="badge rounded-pill" :class="severityBadgeClass(rec.severity_level)">ระดับ {{ rec.severity_level }}</span>
                  </td>
                  <td>
                    <div class="fw-semibold">{{ rec.drug_name }}</div>
                    <span v-if="Number(rec.is_had) === 1" class="badge bg-danger text-white" style="font-size: 0.65rem">HAD</span>
                  </td>
                  <td class="small">{{ rec.description }}</td>
                  <td class="small fw-semibold">{{ rec.reporter_name }}</td>
                  <td class="text-center">
                    <div class="btn-group btn-group-sm">
                      <button type="button" class="btn btn-outline-primary" @click="openFormModal(rec)"><i class="bi bi-pencil"></i></button>
                      <button type="button" class="btn btn-outline-danger" @click="deleteRecord(rec)"><i class="bi bi-trash"></i></button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Detailed Incident Form -->
    <div v-if="showModal" class="modal fade show d-block modal-backdrop-custom">
      <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header bg-danger text-white border-0 px-4 py-3">
            <h5 class="modal-title fw-bold">
              <i class="bi bi-capsule-pill me-2"></i>
              {{ form.id ? 'แก้ไขบันทึกเหตุการณ์' : 'บันทึกความคลาดเคลื่อนทางยา (ละเอียด A–I)' }}
            </h5>
            <button type="button" class="btn-close btn-close-white" @click="showModal = false"></button>
          </div>
          <div class="modal-body p-4">
            <div class="row g-3">
              <div class="col-6 col-md-3">
                <label class="form-label small fw-bold">วันที่เกิดเหตุ *</label>
                <input type="date" class="form-control" v-model="form.incident_date" />
              </div>
              <div class="col-6 col-md-2">
                <label class="form-label small fw-bold">เวลา</label>
                <input type="time" class="form-control" v-model="form.incident_time" />
              </div>
              <div class="col-6 col-md-2">
                <label class="form-label small fw-bold">เวร</label>
                <select class="form-select" v-model="form.shift_code">
                  <option value="ด">ด (ดึก)</option>
                  <option value="ช">ช (เช้า)</option>
                  <option value="บ">บ (บ่าย)</option>
                </select>
              </div>
              <div class="col-6 col-md-5">
                <label class="form-label small fw-bold">หน่วยงาน *</label>
                <input type="text" class="form-control" list="medErrDeptList" v-model="form.department_name" />
              </div>
              <div class="col-6 col-md-3">
                <label class="form-label small fw-bold">HN ผู้ป่วย</label>
                <input type="text" class="form-control" v-model="form.hn" />
              </div>
              <div class="col-6 col-md-4">
                <label class="form-label small fw-bold">ชื่อผู้ป่วย</label>
                <input type="text" class="form-control" v-model="form.patient_name" />
              </div>
              <div class="col-12 col-md-5">
                <label class="form-label small fw-bold">ชื่อยา *</label>
                <div class="d-flex align-items-center gap-2">
                  <input type="text" class="form-control" v-model="form.drug_name" />
                  <div class="form-check text-nowrap mb-0">
                    <input class="form-check-input" type="checkbox" id="isHadCheck" v-model="form.is_had" />
                    <label class="form-check-label small fw-bold text-danger" for="isHadCheck">HAD</label>
                  </div>
                </div>
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label small fw-bold">ประเภทความคลาดเคลื่อน *</label>
                <select class="form-select" v-model="form.error_type">
                  <option v-for="et in errorTypes" :key="et" :value="et">{{ et }}</option>
                </select>
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label small fw-bold">ระดับความรุนแรง (A–I) *</label>
                <select class="form-select" v-model="form.severity_level">
                  <option v-for="sev in severityOptions" :key="sev.code" :value="sev.code">
                    ระดับ {{ sev.code }} — {{ sev.desc }}
                  </option>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label small fw-bold">รายละเอียดเหตุการณ์ *</label>
                <textarea class="form-control" rows="3" v-model="form.description"></textarea>
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label small fw-bold">สาเหตุ</label>
                <textarea class="form-control" rows="2" v-model="form.cause_analysis"></textarea>
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label small fw-bold">การแก้ไข / ป้องกัน</label>
                <textarea class="form-control" rows="2" v-model="form.corrective_action"></textarea>
              </div>
              <div class="col-6">
                <label class="form-label small fw-bold">ผู้รายงาน *</label>
                <input type="text" class="form-control" v-model="form.reporter_name" />
              </div>
              <div class="col-6">
                <label class="form-label small fw-bold">สถานะ</label>
                <select class="form-select" v-model="form.status">
                  <option value="OPEN">รอทบทวน</option>
                  <option value="REVIEWED">ทบทวนแล้ว</option>
                  <option value="CLOSED">แก้ไขเสร็จสิ้น</option>
                </select>
              </div>
            </div>
          </div>
          <div class="modal-footer border-top px-4 py-3">
            <button type="button" class="btn btn-light border rounded-pill px-4" @click="showModal = false">ยกเลิก</button>
            <button type="button" class="btn btn-danger rounded-pill px-4 fw-semibold" @click="saveRecord" :disabled="saving">
              <span v-if="saving" class="spinner-border spinner-border-sm me-1"></span>
              บันทึกข้อมูล
            </button>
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

const CHECKLIST_ITEMS = [
  { code: 'H1', displayNo: '1', label: 'Prescribing error โดยแพทย์ (พยาบาลพบก่อนส่งเภสัช)', isHeader: true },
  { code: '1.1', displayNo: '1.1', label: '1.1 แพทย์สั่งยาผิดชนิด' },
  { code: '1.2', displayNo: '1.2', label: '1.2 แพทย์สั่งยาผิดขนาด' },
  { code: '1.3', displayNo: '1.3', label: '1.3 แพทย์สั่งยาผิดคน' },
  { code: '1.4', displayNo: '1.4', label: '1.4 แพทย์สั่งยาผิดวิธี' },
  { code: '1.5', displayNo: '1.5', label: '1.5 ยกเลิกคำสั่งด้วยวาจา' },
  { code: '1.6', displayNo: '1.6', label: '1.6 แพทย์ไม่ลงนาม ร.ค.ส.ทางโทรศัพท์/วาจาภายใน 24 ชม.' },
  { code: '1.7', displayNo: '1.7', label: '1.7 แพทย์ไม่เขียนคำสั่งการรักษาทันทีที่พ้นภาวะวิกฤต' },
  { code: '1.8', displayNo: '1.8', label: '1.8 อื่นๆ เช่น สั่งยาที่ผู้ป่วยแพ้/ลายมือไม่ชัด/ตัวย่อแยกไม่ได้' },

  { code: 'H2', displayNo: '2', label: 'Prescribing error (พบก่อนให้ผู้ป่วย/ได้รับแจ้งจากผู้ป่วย)', isHeader: true },
  { code: '2.1', displayNo: '2.1', label: '2.1 ลอกคำสั่งผิด' },
  { code: '2.2', displayNo: '2.2', label: '2.2 จัดเตรียมยาผิดชนิด' },
  { code: '2.3', displayNo: '2.3', label: '2.3 จัดเตรียมยาผิดขนาด' },
  { code: '2.4', displayNo: '2.4', label: '2.4 จัดเตรียมยาผิดวิธี' },
  { code: '2.5', displayNo: '2.5', label: '2.5 จัดเตรียมยาผิดเวลา' },
  { code: '2.6', displayNo: '2.6', label: '2.6 จัดเตรียมยาผิดคน' },
  { code: '2.7', displayNo: '2.7', label: '2.7 อื่นๆ' },

  { code: 'H3', displayNo: '3', label: 'Dispensing error จ่ายยาผิดให้กับผู้ป่วย (โดยเภสัช)', isHeader: true },
  { code: '3.1', displayNo: '3.1', label: '3.1 จ่ายยาผิดคน' },
  { code: '3.2', displayNo: '3.2', label: '3.2 จ่ายยาผิดขนาด' },
  { code: '3.3', displayNo: '3.3', label: '3.3 จ่ายยาผิดจำนวน' },
  { code: '3.4', displayNo: '3.4', label: '3.4 จ่ายยาผิดวิธี' },
  { code: '3.5', displayNo: '3.5', label: '3.5 จ่ายยาผิดชนิด' },
  { code: '3.6', displayNo: '3.6', label: '3.6 อื่นๆ' },

  { code: 'H4', displayNo: '4', label: 'Admin error (บริหารยาผิดพลาด โดยพยาบาล)', isHeader: true },
  { code: '4.1', displayNo: '4.1', label: '4.1 พบยาอันตรายไม่เก็บในที่มิดชิด' },
  { code: '4.2', displayNo: '4.2', label: '4.2 การเก็บรักษาไม่ถูกต้อง' },
  { code: '4.3', displayNo: '4.3', label: '4.3 ยาหมดอายุ' },
  { code: '4.4', displayNo: '4.4', label: '4.4 ให้ยาผู้ป่วยผิด (ภาพรวม)', isHeader: true },
  { code: '4.4.1', displayNo: '-', label: '- ให้ยา/สารละลายผิดขนาด', isSub: true },
  { code: '4.4.2', displayNo: '-', label: '- ให้ยา/สารละลายผิดเวลา', isSub: true },
  { code: '4.4.3', displayNo: '-', label: '- ให้ยา/สารละลายผิดคน', isSub: true },
  { code: '4.4.4', displayNo: '-', label: '- ให้ยา/สารละลายผิดวิธี', isSub: true },
  { code: '4.4.5', displayNo: '-', label: '- ให้ยา/สารละลายผิดชนิด', isSub: true },
  { code: '4.4.6', displayNo: '-', label: '- ให้ยา/สารละลายผิดเทคนิค', isSub: true },
  { code: '4.5', displayNo: '4.5', label: '4.5 ลืมให้ยา' },
  { code: '4.6', displayNo: '4.6', label: '4.6 ลืมบันทึก' },
  { code: '4.7', displayNo: '4.7', label: '4.7 ลืมบันทึกอุณหภูมิตู้เย็น' }
];

export default {
  name: 'MedicationErrorView',
  data() {
    const now = new Date();
    const yyyy = now.getFullYear();
    const mm = String(now.getMonth() + 1).padStart(2, '0');
    const dd = String(now.getDate()).padStart(2, '0');
    const h = now.getHours();
    const defaultShift = h >= 8 && h < 16 ? 'ช' : h >= 16 ? 'บ' : 'ด';

    return {
      activeTab: 'shift',
      loading: false,
      saving: false,
      savingShift: false,
      showModal: false,
      selectedDept: localStorage.getItem('med_error_dept') || 'ห้องคลอด (LR)',
      selectedMonth: now.getMonth() + 1,
      selectedYear: yyyy,
      shiftFormDate: `${yyyy}-${mm}-${dd}`,
      shiftFormCode: defaultShift,
      shiftInspector: localStorage.getItem('user_name') || '',
      shiftCounts: {},
      shiftNotes: {},
      shiftLogsMap: {},
      records: [],
      departments: [],
      filterErrorType: '',
      filterSeverity: '',
      filterSearch: '',
      checklistItems: CHECKLIST_ITEMS,
      shiftOptions: [
        { code: 'ด', label: 'ดึก' },
        { code: 'ช', label: 'เช้า' },
        { code: 'บ', label: 'บ่าย' }
      ],
      months: [
        'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
        'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'
      ],
      errorTypes: [
        'Prescribing Error (ความคลาดเคลื่อนจากการสั่งใช้ยา)',
        'Transcribing Error (ความคลาดเคลื่อนจากการคัดลอกคำสั่งใช้ยา)',
        'Pre-dispensing Error (ความคลาดเคลื่อนก่อนจ่ายยา)',
        'Dispensing Error (ความคลาดเคลื่อนจากการจ่ายยา)',
        'Administration Error (ความคลาดเคลื่อนจากการบริหารยา)',
        'อื่น ๆ'
      ],
      severityOptions: [
        { code: 'A', desc: 'มีโอกาสก่อให้เกิดความคลาดเคลื่อน (ยังไม่เกิด)' },
        { code: 'B', desc: 'เกิดความคลาดเคลื่อนขึ้น แต่ไม่ถึงผู้ป่วย' },
        { code: 'C', desc: 'ถึงผู้ป่วย แต่ไม่เกิดอันตราย' },
        { code: 'D', desc: 'ถึงผู้ป่วย ไม่เกิดอันตราย แต่ต้องเฝ้าระวัง' },
        { code: 'E', desc: 'เกิดอันตรายชั่วคราว ต้องรักษา/แก้ไข' },
        { code: 'F', desc: 'เกิดอันตรายชั่วคราว ต้องอยู่ รพ. นานขึ้น' },
        { code: 'G', desc: 'เกิดอันตรายถาวรแก่ผู้ป่วย' },
        { code: 'H', desc: 'เกิดอันตรายถึงขั้นต้องช่วยชีวิต' },
        { code: 'I', desc: 'เกิดอันตรายถึงขั้นเสียชีวิต' }
      ],
      form: {
        id: 0,
        incident_date: '',
        incident_time: '',
        shift_code: 'ช',
        department_name: '',
        hn: '',
        patient_name: '',
        error_type: 'Administration Error (ความคลาดเคลื่อนจากการบริหารยา)',
        severity_level: 'B',
        drug_name: '',
        is_had: false,
        description: '',
        cause_analysis: '',
        corrective_action: '',
        reporter_name: '',
        status: 'OPEN'
      }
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
        if (k.startsWith(prefix)) {
          return v;
        }
      }
      return null;
    }
  },
  async mounted() {
    const ok = await this.checkAccess();
    if (!ok) return;
    this.initShiftFormEmpty();
    await this.fetchDepartments();
    await Promise.all([this.fetchShiftLogs(), this.fetchRecords()]);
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
        if (perms.includes('administrator') || perms.includes('menu_med_error')) {
          return true;
        }
        await Swal.fire('ไม่มีสิทธิ์เข้าถึง', 'คุณไม่มีสิทธิ์ใช้งานเมนูบันทึกความคลาดเคลื่อนทางยา (Medication Error)', 'warning');
        this.$router.push('/home-backoffice');
        return false;
      } catch {
        return true;
      }
    },
    initShiftFormEmpty() {
      const counts = {};
      const notes = {};
      for (const it of this.checklistItems) {
        if (!it.isHeader) {
          counts[it.code] = 0;
          notes[it.code] = '';
        }
      }
      this.shiftCounts = counts;
      this.shiftNotes = notes;
    },
    async fetchDepartments() {
      try {
        const res = await axios.get('/api-digital/dept_schedule/api.php', { params: { action: 'departments' } });
        if (res.data?.status === 'success') {
          this.departments = res.data.data || [];
        }
      } catch {
        // optional
      }
    },
    async onDeptOrPeriodChange() {
      if (this.selectedDept) {
        localStorage.setItem('med_error_dept', this.selectedDept);
      }
      await Promise.all([this.fetchShiftLogs(), this.fetchRecords()]);
    },
    async fetchShiftLogs() {
      try {
        const res = await axios.get('/api-digital/med_error/api.php', {
          params: {
            action: 'get_shift_logs',
            department_name: this.selectedDept,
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
      for (const it of this.checklistItems) {
        if (it.isHeader) continue;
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
      for (const it of this.checklistItems) {
        if (!it.isHeader) {
          this.shiftCounts[it.code] = 0;
        }
      }
      await this.saveCurrentShift();
    },
    async saveCurrentShift() {
      if (!this.selectedDept.trim() || !this.shiftFormDate) {
        Swal.fire('กรอกข้อมูลไม่ครบ', 'กรุณาระบุหน่วยงานและวันที่', 'warning');
        return;
      }
      this.savingShift = true;
      try {
        const items = this.checklistItems
          .filter((it) => !it.isHeader)
          .map((it) => ({
            item_code: it.code,
            event_count: Math.max(0, Number(this.shiftCounts[it.code] || 0)),
            note: String(this.shiftNotes[it.code] || '').trim()
          }));
        const res = await axios.post('/api-digital/med_error/api.php', {
          action: 'save_shift_logs',
          department_name: this.selectedDept.trim(),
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
        if (k.startsWith(prefix) && v.inspector_name) {
          return v;
        }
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
        await axios.post('/api-digital/med_error/api.php', {
          action: 'save_cell_log',
          department_name: this.selectedDept.trim(),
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
      const rows = this.checklistItems.map((it) => {
        const obj = {
          'ลำดับ': it.displayNo,
          'รายการ': it.label
        };
        if (!it.isHeader) {
          for (const d of this.daysInMonth) {
            for (const sh of ['ด', 'ช', 'บ']) {
              obj[`${d}-${sh}`] = this.formatCellDisplay(it.code, d, sh) || '';
            }
          }
          const total = this.getRowMonthlyTotal(it.code);
          obj['รวม'] = total > 0 ? total : '-';
        }
        return obj;
      });
      const ws = XLSX.utils.json_to_sheet(rows);
      const wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, 'MedError_Monthly');
      XLSX.writeFile(wb, `Medication_Error_${this.selectedDept}_${this.selectedYear + 543}_${this.selectedMonth}.xlsx`);
    },
    async fetchRecords() {
      this.loading = true;
      try {
        const res = await axios.get('/api-digital/med_error/api.php', {
          params: {
            action: 'list',
            year: this.selectedYear,
            month: this.selectedMonth,
            severity: this.filterSeverity,
            error_type: this.filterErrorType,
            search: this.filterSearch
          }
        });
        if (res.data?.status === 'success') {
          this.records = res.data.data || [];
        }
      } catch (e) {
        console.error(e);
      } finally {
        this.loading = false;
      }
    },
    openFormModal(rec = null) {
      if (rec) {
        this.form = { ...rec, is_had: Number(rec.is_had) === 1 };
      } else {
        this.form = {
          id: 0,
          incident_date: this.shiftFormDate,
          incident_time: '',
          shift_code: this.shiftFormCode,
          department_name: this.selectedDept,
          hn: '',
          patient_name: '',
          error_type: this.errorTypes[4],
          severity_level: 'B',
          drug_name: '',
          is_had: false,
          description: '',
          cause_analysis: '',
          corrective_action: '',
          reporter_name: localStorage.getItem('user_name') || '',
          status: 'OPEN'
        };
      }
      this.showModal = true;
    },
    async saveRecord() {
      if (!this.form.incident_date || !this.form.department_name.trim() || !this.form.drug_name.trim() || !this.form.description.trim() || !this.form.reporter_name.trim()) {
        Swal.fire('กรอกข้อมูลไม่ครบ', 'กรุณากรอก วันที่, หน่วยงาน, ชื่อยา, รายละเอียด และผู้รายงาน', 'warning');
        return;
      }
      this.saving = true;
      try {
        const res = await axios.post('/api-digital/med_error/api.php', {
          action: 'save',
          ...this.form,
          reporter_id: localStorage.getItem('user_id') || null
        });
        if (res.data?.status === 'success') {
          this.showModal = false;
          await this.fetchRecords();
        } else {
          Swal.fire('ไม่สำเร็จ', res.data?.message || 'บันทึกไม่สำเร็จ', 'error');
        }
      } catch (e) {
        console.error(e);
      } finally {
        this.saving = false;
      }
    },
    async deleteRecord(rec) {
      const cf = await Swal.fire({
        title: 'ยืนยันการลบ?',
        text: `ต้องการลบรายการ "${rec.drug_name}" ใช่หรือไม่`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'ลบรายการ',
        cancelButtonText: 'ยกเลิก'
      });
      if (!cf.isConfirmed) return;
      await axios.post('/api-digital/med_error/api.php', { action: 'delete', id: rec.id });
      await this.fetchRecords();
    },
    formatThaiDate(dateStr) {
      if (!dateStr) return '-';
      const parts = String(dateStr).split('-');
      if (parts.length !== 3) return dateStr;
      return `${parseInt(parts[2], 10)}/${parseInt(parts[1], 10)}/${parseInt(parts[0], 10) + 543}`;
    },
    severityBadgeClass(sev) {
      if (['E', 'F', 'G', 'H', 'I'].includes(sev)) return 'bg-danger text-white';
      if (['C', 'D'].includes(sev)) return 'bg-warning text-dark';
      return 'bg-success-subtle text-success border border-success-subtle';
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
.me-matrix-table .sticky-no {
  position: sticky;
  left: 0;
  background: #fff;
  z-index: 2;
}
.me-matrix-table .sticky-item {
  position: sticky;
  left: 42px;
  background: #fff;
  z-index: 2;
  border-right: 2px solid #dee2e6;
}
.me-matrix-table thead .sticky-no,
.me-matrix-table thead .sticky-item {
  background: #f8f9fa;
  z-index: 3;
}
.me-matrix-table .table-secondary .sticky-no,
.me-matrix-table .table-secondary .sticky-item {
  background: #e2e3e5;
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
  .med-error-page {
    padding: 0 !important;
  }
  .me-matrix-table .sticky-no,
  .me-matrix-table .sticky-item {
    position: static;
  }
  .me-matrix-table {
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
