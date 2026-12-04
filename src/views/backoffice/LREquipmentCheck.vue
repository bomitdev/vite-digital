<template>
  <div class="lr-page min-vh-100 bg-light py-4">
    <div class="container-fluid px-3 px-lg-4" style="max-width: 1400px;">
      <!-- Top Bar -->
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 no-print">
        <div>
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
              <li class="breadcrumb-item"><router-link to="/home-backoffice">หน้าหลัก</router-link></li>
              <li class="breadcrumb-item active">ตรวจเช็กอุปกรณ์ห้องคลอด (LR)</li>
            </ol>
          </nav>
          <h3 class="fw-bold text-dark mb-0">
            <i class="bi bi-heart-pulse-fill text-danger me-2"></i>ระบบตรวจเช็กอุปกรณ์การแพทย์ห้องคลอด (LR)
          </h3>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <input type="date" class="form-control form-control-sm" style="width: auto;" v-model="checkDate" @change="fetchInit" />
          <div class="btn-group btn-group-sm" role="group">
            <button
              v-for="s in shiftOptions"
              :key="s.code"
              type="button"
              class="btn fw-semibold"
              :class="shiftCode === s.code ? 'btn-primary' : 'btn-outline-secondary bg-white'"
              @click="shiftCode = s.code; fetchInit()"
            >
              {{ s.label }}
            </button>
          </div>
          <button class="btn btn-sm btn-outline-secondary rounded-pill px-3" @click="$router.push('/home-backoffice')">
            <i class="bi bi-arrow-left me-1"></i>กลับ
          </button>
        </div>
      </div>

      <!-- Summary Cards -->
      <div class="row g-3 mb-4 no-print">
        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
            <small class="text-muted fw-semibold">อุปกรณ์ทั้งหมด</small>
            <div class="fs-3 fw-bold text-dark">{{ equipments.length }} <span class="fs-6 fw-normal text-muted">รายการ</span></div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
            <small class="text-muted fw-semibold">ตรวจแล้ว (เวร {{ shiftCode }})</small>
            <div class="fs-3 fw-bold text-primary">{{ checkedCount }} <span class="fs-6 fw-normal text-muted">/ {{ equipments.length }}</span></div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
            <small class="text-muted fw-semibold">พร้อมใช้งาน</small>
            <div class="fs-3 fw-bold text-success">{{ normalCount }}</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
            <small class="text-muted fw-semibold">พบปัญหา / ชำรุด</small>
            <div class="fs-3 fw-bold" :class="issueCount > 0 ? 'text-danger' : 'text-secondary'">{{ issueCount }}</div>
          </div>
        </div>
      </div>

      <!-- Navigation Tabs -->
      <ul class="nav nav-pills gap-2 mb-3 no-print">
        <li class="nav-item">
          <button class="nav-link rounded-pill fw-semibold" :class="{ active: activeTab === 'check' }" @click="activeTab = 'check'">
            <i class="bi bi-clipboard2-check me-1"></i>ตรวจเช็กอุปกรณ์
          </button>
        </li>
        <li class="nav-item">
          <button class="nav-link rounded-pill fw-semibold" :class="{ active: activeTab === 'history' }" @click="activeTab = 'history'">
            <i class="bi bi-clock-history me-1"></i>ประวัติการตรวจล่าสุด
          </button>
        </li>
        <li class="nav-item">
          <button class="nav-link rounded-pill fw-semibold" :class="{ active: activeTab === 'report' }" @click="activeTab = 'report'; fetchMonthlyReport()">
            <i class="bi bi-calendar3 me-1"></i>รายงานประจำเดือน (HA)
          </button>
        </li>
        <li class="nav-item">
          <button class="nav-link rounded-pill fw-semibold" :class="{ active: activeTab === 'settings' }" @click="activeTab = 'settings'">
            <i class="bi bi-gear me-1"></i>ตั้งค่าอุปกรณ์ & แจ้งเตือน
          </button>
        </li>
      </ul>

      <!-- TAB 1: Checklist -->
      <div v-if="activeTab === 'check'" class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div v-if="loading" class="text-center py-5">
          <div class="spinner-border text-primary"></div>
        </div>
        <div v-else class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="ps-4" style="width: 95px;">รหัส</th>
                <th>รายการอุปกรณ์ / จุดติดตั้ง / คงเหลือล่าสุด</th>
                <th class="text-center text-nowrap" style="width: 100px;">ความถี่</th>
                <th class="text-center text-nowrap" style="width: 120px;">สถานะ</th>
                <th style="width: 190px;">ผู้ตรวจ / เวลา</th>
                <th class="text-end pe-4 text-nowrap" style="width: 260px;">ตรวจเช็ก</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="equipments.length === 0">
                <td colspan="6" class="text-center py-4 text-muted">ยังไม่มีรายการอุปกรณ์</td>
              </tr>
              <tr
                v-for="eq in equipments"
                :key="eq.id"
                :class="eq.current_session?.overall_status === 'ISSUE' ? 'table-danger' : ''"
              >
                <td class="ps-4 text-nowrap">
                  <span class="badge bg-light text-primary border">{{ eq.code }}</span>
                </td>
                <td>
                  <div class="fw-bold text-dark">{{ eq.name }}</div>
                  <div class="small text-muted">
                    <i class="bi bi-geo-alt me-1"></i>{{ eq.location || 'ห้องคลอด (LR)' }} • {{ eq.items.length }} หัวข้อตรวจ
                  </div>
                  <div v-if="stockSummaryItems(eq).length > 0" class="mt-1 d-flex flex-wrap gap-1">
                    <span
                      v-for="si in stockSummaryItems(eq)"
                      :key="'si-' + si.id"
                      class="badge rounded-pill px-2 py-1"
                      :class="si.min_val !== null && si.current_qty !== null && si.current_qty < si.min_val ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-info-subtle text-dark border'"
                    >
                      {{ si.item_label }}: คงเหลือ <strong>{{ si.current_qty ?? si.target_qty ?? 0 }}</strong> {{ si.unit_label }}
                    </span>
                  </div>
                </td>
                <td class="text-center text-nowrap">
                  <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2">{{ frequencyLabel(eq.frequency) }}</span>
                </td>
                <td class="text-center text-nowrap">
                  <span v-if="!eq.current_session" class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-1">
                    ยังไม่ตรวจ
                  </span>
                  <span v-else-if="eq.current_session.overall_status === 'NORMAL'" class="badge bg-success-subtle text-success rounded-pill px-3 py-1">
                    <i class="bi bi-check-circle-fill me-1"></i>พร้อมใช้
                  </span>
                  <span v-else class="badge bg-danger-subtle text-danger rounded-pill px-3 py-1">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>พบปัญหา
                  </span>
                </td>
                <td class="small">
                  <template v-if="eq.current_session">
                    <div class="fw-semibold text-dark">{{ eq.current_session.checker_name }}</div>
                    <div class="text-muted">{{ formatDateTime(eq.current_session.updated_at) }}</div>
                  </template>
                  <span v-else class="text-muted">-</span>
                </td>
                <td class="text-end pe-4 text-nowrap">
                  <div class="d-inline-flex gap-1">
                    <button
                      type="button"
                      class="btn btn-sm btn-success rounded-pill px-3 fw-semibold"
                      @click="quickPassAll(eq)"
                      :disabled="savingCheck || hasNumericItems(eq)"
                      :title="hasNumericItems(eq) ? 'อุปกรณ์นี้มีช่องกรอกตัวเลข/จำนวน กรุณากดตรวจรายละเอียด' : 'ติ๊กปกติทั้งหมดและบันทึกทันที'"
                    >
                      <i class="bi bi-check-all me-1"></i>ปกติทั้งหมด
                    </button>
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold"
                      @click="openCheckModal(eq)"
                    >
                      <i class="bi bi-pencil-square me-1"></i>ตรวจรายละเอียด
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- TAB 2: History -->
      <div v-else-if="activeTab === 'history'" class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="ps-4">วันที่ / เวร</th>
                <th>อุปกรณ์</th>
                <th>รายละเอียด / ใช้ไป-คงเหลือ</th>
                <th>ผู้ตรวจ</th>
                <th class="text-center">ผลตรวจ</th>
                <th>หมายเหตุ</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="history.length === 0">
                <td colspan="6" class="text-center py-4 text-muted">ยังไม่มีประวัติการตรวจเช็ก</td>
              </tr>
              <tr v-for="h in history" :key="h.id">
                <td class="ps-4 small text-nowrap">
                  <strong>{{ formatDate(h.check_date) }}</strong>
                  <span class="badge bg-light text-dark border ms-1">เวร {{ h.shift_code }}</span>
                </td>
                <td>
                  <div class="fw-semibold">{{ h.equipment_code }} - {{ h.equipment_name }}</div>
                  <small class="text-muted">{{ h.category }}</small>
                </td>
                <td class="small">
                  <div v-if="getHistoryStockAndNumberDetails(h).length > 0" class="d-flex flex-column gap-1">
                    <div v-for="(d, di) in getHistoryStockAndNumberDetails(h)" :key="di">
                      <span class="fw-medium">{{ d.item_label }}:</span>
                      <template v-if="d.check_type === 'STOCK'">
                        <span class="badge bg-warning-subtle text-dark border ms-1">ใช้ไป {{ d.used_qty ?? 0 }} {{ d.unit_label }}</span>
                        <span
                          class="badge border ms-1"
                          :class="d.status === 'FAIL' ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success'"
                        >
                          คงเหลือ {{ d.remaining_qty ?? '-' }} {{ d.unit_label }}
                        </span>
                      </template>
                      <template v-else-if="d.check_type === 'NUMBER'">
                        <span
                          class="badge border ms-1"
                          :class="d.status === 'FAIL' ? 'bg-danger-subtle text-danger' : 'bg-info-subtle text-dark'"
                        >
                          {{ d.measured_value || '-' }} {{ d.unit_label }}
                        </span>
                      </template>
                    </div>
                  </div>
                  <div v-else-if="getHistoryFailedDetails(h).length > 0" class="text-danger">
                    พบปัญหา: {{ getHistoryFailedDetails(h).map(d => d.item_label).join(', ') }}
                  </div>
                  <span v-else class="text-muted">ตรวจครบปกติ</span>
                </td>
                <td class="small">{{ h.checker_name }}</td>
                <td class="text-center">
                  <span v-if="h.overall_status === 'NORMAL'" class="badge bg-success-subtle text-success rounded-pill px-3">พร้อมใช้</span>
                  <span v-else class="badge bg-danger-subtle text-danger rounded-pill px-3">พบปัญหา</span>
                </td>
                <td class="small text-muted">{{ h.note || '-' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- TAB 3: Monthly HA Report -->
      <div v-else-if="activeTab === 'report'" class="card border-0 shadow-sm rounded-4 p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
          <div class="d-flex align-items-center gap-2">
            <select class="form-select form-select-sm" style="width: auto;" v-model.number="reportMonth" @change="fetchMonthlyReport">
              <option v-for="(m, i) in thaiMonths" :key="i" :value="i + 1">{{ m }}</option>
            </select>
            <select class="form-select form-select-sm" style="width: auto;" v-model.number="reportYear" @change="fetchMonthlyReport">
              <option v-for="y in [currentYear - 1, currentYear, currentYear + 1]" :key="y" :value="y">พ.ศ. {{ y + 543 }}</option>
            </select>
          </div>
          <button class="btn btn-sm btn-primary rounded-pill px-3" @click="printReport">
            <i class="bi bi-printer me-1"></i>พิมพ์รายงานประจำเดือน
          </button>
        </div>

        <div class="text-center mb-3">
          <h5 class="fw-bold mb-1">แบบบันทึกการตรวจเช็กอุปกรณ์การแพทย์ ห้องคลอด (LR)</h5>
          <div class="small text-muted">ประจำเดือน {{ thaiMonths[reportMonth - 1] }} พ.ศ. {{ reportYear + 543 }} (✓ = พร้อมใช้งาน, ! = พบปัญหา)</div>
        </div>

        <div class="table-responsive">
          <table class="table table-bordered table-sm align-middle text-center" style="font-size: 0.72rem;">
            <thead class="table-light">
              <tr>
                <th rowspan="2" class="text-start" style="min-width: 180px;">รายการอุปกรณ์</th>
                <th v-for="d in monthlyData.days_in_month" :key="'h-' + d" colspan="3">{{ d }}</th>
              </tr>
              <tr>
                <template v-for="d in monthlyData.days_in_month" :key="'s-' + d">
                  <th>ช</th><th>บ</th><th>ด</th>
                </template>
              </tr>
            </thead>
            <tbody>
              <tr v-for="eq in monthlyData.equipments" :key="'r-' + eq.id">
                <td class="text-start fw-semibold text-nowrap">{{ eq.code }} {{ eq.name }}</td>
                <template v-for="d in monthlyData.days_in_month" :key="'c-' + eq.id + '-' + d">
                  <td v-for="sc in ['ช', 'บ', 'ด']" :key="sc" class="p-0" :title="getMatrixTooltip(eq.id, d, sc)">
                    <span v-if="getMatrixCell(eq.id, d, sc)?.status === 'NORMAL'" class="text-success fw-bold">✓</span>
                    <span v-else-if="getMatrixCell(eq.id, d, sc)?.status === 'ISSUE'" class="text-danger fw-bold">!</span>
                  </td>
                </template>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- TAB 4: Settings -->
      <div v-else-if="activeTab === 'settings'" class="row g-4">
        <div class="col-12">
          <div class="card border-0 shadow-sm rounded-4 p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-bell-fill text-success me-2"></i>ตั้งค่าแจ้งเตือน MOPH Notify (เมื่อพบอุปกรณ์ชำรุด)</h6>
            <div class="row g-2 align-items-center">
              <div class="col-md-5">
                <select class="form-select form-select-sm" v-model="notifyChannel">
                  <option value="">-- ไม่ส่งแจ้งเตือน --</option>
                  <option v-for="ch in notifyChannels" :key="ch.channel_code" :value="ch.channel_code">
                    {{ ch.channel_name }} ({{ ch.channel_code }})
                  </option>
                </select>
              </div>
              <div class="col-auto">
                <button class="btn btn-sm btn-success rounded-pill px-3" @click="saveNotifySettings">บันทึกช่องทางแจ้งเตือน</button>
              </div>
            </div>
          </div>
        </div>

        <div class="col-12">
          <div class="card border-0 shadow-sm rounded-4 p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h6 class="fw-bold mb-0"><i class="bi bi-tools text-primary me-2"></i>ทะเบียนอุปกรณ์ & หัวข้อตรวจเช็ก</h6>
              <button class="btn btn-sm btn-primary rounded-pill px-3" @click="openEquipmentModal()">
                <i class="bi bi-plus-lg me-1"></i>เพิ่มอุปกรณ์ใหม่
              </button>
            </div>
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th>รหัส</th>
                    <th>ชื่ออุปกรณ์</th>
                    <th>หมวดหมู่</th>
                    <th>ความถี่</th>
                    <th class="text-center">หัวข้อตรวจ</th>
                    <th class="text-end">จัดการ</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="eq in equipments" :key="'set-' + eq.id">
                    <td><span class="badge bg-light text-primary border">{{ eq.code }}</span></td>
                    <td class="fw-semibold">{{ eq.name }}</td>
                    <td class="small">{{ eq.category }}</td>
                    <td class="small">{{ frequencyLabel(eq.frequency) }}</td>
                    <td class="text-center"><span class="badge bg-secondary-subtle text-dark rounded-pill">{{ eq.items.length }} ข้อ</span></td>
                    <td class="text-end text-nowrap">
                      <button class="btn btn-sm btn-outline-dark rounded-pill px-2 me-1" @click="openQrModal(eq)" title="QR Code สำหรับสแกนตรวจ">
                        <i class="bi bi-qr-code"></i>
                      </button>
                      <button class="btn btn-sm btn-outline-primary rounded-pill px-2 me-1" @click="openEquipmentModal(eq)">
                        <i class="bi bi-pencil-square"></i>
                      </button>
                      <button class="btn btn-sm btn-outline-danger rounded-pill px-2" @click="deleteEquipment(eq)">
                        <i class="bi bi-trash"></i>
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Check Equipment Detail -->
    <div v-if="activeCheckEquip" class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15,23,42,0.55);" @click.self="activeCheckEquip = null">
      <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 shadow-lg">
          <div class="modal-header bg-light border-bottom px-4 py-3">
            <div>
              <span class="badge bg-primary me-2">{{ activeCheckEquip.code }}</span>
              <span class="fw-bold fs-5">{{ activeCheckEquip.name }}</span>
              <div class="small text-muted">วันที่ {{ formatDate(checkDate) }} • เวร {{ shiftCode }} • ผู้ตรวจ: {{ currentCheckerName }}</div>
            </div>
            <button type="button" class="btn-close" @click="activeCheckEquip = null"></button>
          </div>
          <div class="modal-body p-4">
            <div v-for="(item, idx) in checkDetailsForm" :key="item.checklist_item_id" class="border rounded-3 p-3 mb-3 bg-white">
              <div class="fw-semibold text-dark mb-2">{{ idx + 1 }}. {{ item.label }}</div>
              <div class="row g-2 align-items-center">
                <div class="col-md-5">
                  <div class="btn-group btn-group-sm w-100" role="group">
                    <button type="button" class="btn" :class="item.status === 'PASS' ? 'btn-success' : 'btn-outline-success'" @click="item.status = 'PASS'">ปกติ</button>
                    <button type="button" class="btn" :class="item.status === 'FAIL' ? 'btn-danger' : 'btn-outline-danger'" @click="item.status = 'FAIL'">พบปัญหา</button>
                    <button type="button" class="btn" :class="item.status === 'NA' ? 'btn-secondary' : 'btn-outline-secondary'" @click="item.status = 'NA'">N/A</button>
                  </div>
                </div>
                <div v-if="item.check_type === 'NUMBER'" class="col-md-3">
                  <div class="input-group input-group-sm">
                    <input
                      type="number"
                      step="any"
                      class="form-control"
                      v-model="item.measured_value"
                      @input="evaluateNumericItem(item)"
                      placeholder="ค่าที่วัดได้"
                    />
                    <span v-if="item.unit_label" class="input-group-text">{{ item.unit_label }}</span>
                  </div>
                </div>
                <div v-if="item.check_type === 'STOCK'" class="col-12 mt-2">
                  <div class="row g-2 align-items-center bg-light rounded-3 p-2">
                    <div class="col-md-3 small text-muted">
                      ยกมา/มาตรฐาน: <strong class="text-dark">{{ item.start_qty ?? '-' }} {{ item.unit_label }}</strong>
                      <div v-if="item.min_val !== null" style="font-size: 0.72rem;">ขั้นต่ำ: {{ item.min_val }} {{ item.unit_label }}</div>
                    </div>
                    <div class="col-md-4">
                      <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white">ใช้ไป</span>
                        <input
                          type="number"
                          min="0"
                          step="any"
                          class="form-control"
                          v-model="item.used_qty"
                          @input="onStockUsedChange(item)"
                          placeholder="0"
                        />
                        <span v-if="item.unit_label" class="input-group-text bg-white">{{ item.unit_label }}</span>
                      </div>
                    </div>
                    <div class="col-md-5">
                      <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white">คงเหลือจริง</span>
                        <input
                          type="number"
                          min="0"
                          step="any"
                          class="form-control fw-bold"
                          v-model="item.remaining_qty"
                          @input="evaluateStockItem(item)"
                          placeholder="จำนวนคงเหลือ"
                        />
                        <span v-if="item.unit_label" class="input-group-text bg-white">{{ item.unit_label }}</span>
                      </div>
                    </div>
                  </div>
                </div>
                <div :class="item.check_type === 'NUMBER' ? 'col-md-4' : 'col-md-7'">
                  <input type="text" class="form-control form-control-sm" v-model="item.remark" placeholder="หมายเหตุ / อาการที่พบ..." />
                </div>
              </div>
            </div>
            <div class="mt-2">
              <label class="form-label small fw-bold">หมายเหตุเพิ่มเติม (ถ้ามี)</label>
              <textarea class="form-control form-control-sm" rows="2" v-model="checkNote" placeholder="เช่น แจ้งซ่อมแล้ว / เปลี่ยนถังออกซิเจนสำรองแล้ว"></textarea>
            </div>
          </div>
          <div class="modal-footer border-top px-4 py-3">
            <button type="button" class="btn btn-light border rounded-pill px-4" @click="activeCheckEquip = null">ยกเลิก</button>
            <button type="button" class="btn btn-primary rounded-pill px-4 fw-bold" @click="submitDetailedCheck" :disabled="savingCheck">
              <i class="bi bi-save me-1"></i>{{ savingCheck ? 'กำลังบันทึก...' : 'บันทึกผลตรวจ' }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Add/Edit Equipment -->
    <div v-if="showEquipModal" class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15,23,42,0.55);" @click.self="showEquipModal = false">
      <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 shadow-lg">
          <div class="modal-header bg-light border-bottom px-4 py-3">
            <h5 class="modal-title fw-bold">{{ equipForm.id ? 'แก้ไขอุปกรณ์ห้องคลอด' : 'เพิ่มอุปกรณ์ห้องคลอด' }}</h5>
            <button type="button" class="btn-close" @click="showEquipModal = false"></button>
          </div>
          <div class="modal-body p-4">
            <div class="row g-3 mb-3">
              <div class="col-md-3">
                <label class="form-label small fw-bold">รหัสอุปกรณ์ *</label>
                <input type="text" class="form-control form-control-sm" v-model="equipForm.code" placeholder="เช่น LR-07" />
              </div>
              <div class="col-md-9">
                <label class="form-label small fw-bold">ชื่ออุปกรณ์ *</label>
                <input type="text" class="form-control form-control-sm" v-model="equipForm.name" />
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-bold">หมวดหมู่</label>
                <select class="form-select form-select-sm" v-model="equipForm.category">
                  <option>ช่วยชีวิตฉุกเฉิน</option>
                  <option>ติดตามมารดา/ทารก</option>
                  <option>ปลอดเชื้อ/ทำคลอด</option>
                  <option>ออกซิเจน/ตู้เย็นยา</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-bold">ความถี่การตรวจ</label>
                <select class="form-select form-select-sm" v-model="equipForm.frequency">
                  <option value="SHIFT">ทุกเวร (ช/บ/ด)</option>
                  <option value="DAILY">รายวัน</option>
                  <option value="WEEKLY">รายสัปดาห์</option>
                  <option value="MONTHLY">รายเดือน</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-bold">จุดติดตั้ง</label>
                <input type="text" class="form-control form-control-sm" v-model="equipForm.location" />
              </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-2">
              <label class="form-label small fw-bold mb-0">หัวข้อที่ต้องตรวจเช็ก</label>
              <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2" @click="equipForm.items.push({ item_label: '', check_type: 'PASS_FAIL', unit_label: '', min_val: null, max_val: null, target_qty: null })">
                + เพิ่มหัวข้อ
              </button>
            </div>
            <div v-if="equipForm.items.length === 0" class="text-center text-muted small border rounded-3 py-3 mb-2 bg-light">
              ยังไม่มีหัวข้อตรวจ กดปุ่ม <strong>+ เพิ่มหัวข้อ</strong> ด้านบน แล้วเลือกชนิดเป็น <strong>เช็กจำนวน &amp; ใช้ไป</strong> เพื่อใส่จำนวนครับ
            </div>
            <div v-for="(it, idx) in equipForm.items" :key="idx" class="border rounded-3 p-2 mb-2 bg-light-subtle">
              <div class="row g-2 align-items-center">
                <div class="col-md-7">
                  <input type="text" class="form-control form-control-sm" v-model="it.item_label" placeholder="หัวข้อตรวจ (เช่น เข็มฉีดยา เบอร์ 18)" />
                </div>
                <div class="col-md-4">
                  <select class="form-select form-select-sm" v-model="it.check_type">
                    <option value="PASS_FAIL">ปกติ / พบปัญหา</option>
                    <option value="STOCK">เช็กจำนวน &amp; ใช้ไป</option>
                    <option value="NUMBER">กรอกตัวเลข (เช่น °C, PSI)</option>
                  </select>
                </div>
                <div class="col-md-1 text-end">
                  <button type="button" class="btn btn-sm btn-outline-danger" @click="equipForm.items.splice(idx, 1)" title="ลบหัวข้อ">
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
                <div v-if="it.check_type === 'NUMBER' || it.check_type === 'STOCK'" class="col-12">
                  <div class="row g-2">
                    <div class="col-md-4">
                      <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white">หน่วย</span>
                        <input type="text" class="form-control" v-model="it.unit_label" placeholder="เช่น อัน, กล่อง, ชุด" />
                      </div>
                    </div>
                    <div v-if="it.check_type === 'STOCK'" class="col-md-4">
                      <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white">จำนวนตั้งต้น</span>
                        <input type="number" class="form-control" v-model="it.target_qty" placeholder="เช่น 50" />
                      </div>
                    </div>
                    <div v-if="it.check_type === 'STOCK'" class="col-md-4">
                      <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white">เตือนเมื่อต่ำกว่า</span>
                        <input type="number" class="form-control" v-model="it.min_val" placeholder="เช่น 10" />
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer border-top px-4 py-3">
            <button type="button" class="btn btn-light border rounded-pill px-4" @click="showEquipModal = false">ยกเลิก</button>
            <button type="button" class="btn btn-primary rounded-pill px-4 fw-bold" @click="saveEquipment">บันทึก</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: QR Code -->
    <div v-if="qrEquip" class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15,23,42,0.55);" @click.self="qrEquip = null">
      <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg text-center p-4">
          <h6 class="fw-bold mb-1">{{ qrEquip.code }} - {{ qrEquip.name }}</h6>
          <small class="text-muted mb-3 d-block">สแกนเพื่อเปิดหน้าตรวจเช็กอุปกรณ์นี้ทันที</small>
          <img
            :src="`https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(qrUrl(qrEquip.id))}`"
            alt="QR Code"
            class="mx-auto mb-3 border rounded-3 p-2 bg-white"
            style="width: 200px; height: 200px;"
          />
          <button class="btn btn-sm btn-outline-secondary rounded-pill px-3" @click="qrEquip = null">ปิด</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import Swal from 'sweetalert2';

export default {
  name: 'LREquipmentCheck',
  data() {
    const now = new Date();
    const h = now.getHours();
    const defaultShift = h < 8 ? 'ด' : h < 16 ? 'ช' : 'บ';
    return {
      checkDate: now.toISOString().slice(0, 10),
      shiftCode: defaultShift,
      shiftOptions: [
        { code: 'ช', label: 'เวรเช้า (ช)' },
        { code: 'บ', label: 'เวรบ่าย (บ)' },
        { code: 'ด', label: 'เวรดึก (ด)' }
      ],
      activeTab: 'check',
      loading: false,
      savingCheck: false,
      equipments: [],
      history: [],
      notifyChannel: '',
      notifyChannels: [],
      activeCheckEquip: null,
      checkDetailsForm: [],
      checkNote: '',
      showEquipModal: false,
      equipForm: { id: 0, code: '', name: '', category: 'ช่วยชีวิตฉุกเฉิน', frequency: 'SHIFT', location: 'ห้องคลอด (LR)', items: [] },
      qrEquip: null,
      reportMonth: now.getMonth() + 1,
      reportYear: now.getFullYear(),
      currentYear: now.getFullYear(),
      monthlyData: { days_in_month: 31, equipments: [], matrix: {} },
      thaiMonths: ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม']
    };
  },
  computed: {
    currentCheckerName() {
      return localStorage.getItem('user_name') || 'เจ้าหน้าที่ห้องคลอด';
    },
    checkedCount() {
      return this.equipments.filter((e) => Boolean(e.current_session)).length;
    },
    normalCount() {
      return this.equipments.filter((e) => e.current_session?.overall_status === 'NORMAL').length;
    },
    issueCount() {
      return this.equipments.filter((e) => e.current_session?.overall_status === 'ISSUE').length;
    }
  },
  async mounted() {
    const allowed = await this.checkAccess();
    if (!allowed) return;
    await this.fetchInit();
    const qrEqId = Number(this.$route.query?.eq_id || 0);
    if (qrEqId > 0) {
      const found = this.equipments.find((e) => e.id === qrEqId);
      if (found) this.openCheckModal(found);
    }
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
      } catch (e) {
        return true;
      }
    },
    frequencyLabel(freq) {
      return { SHIFT: 'ทุกเวร', DAILY: 'รายวัน', WEEKLY: 'รายสัปดาห์', MONTHLY: 'รายเดือน' }[freq] || freq;
    },
    hasNumericItems(eq) {
      return (eq.items || []).some((it) => it.check_type === 'NUMBER' || it.check_type === 'STOCK');
    },
    stockSummaryItems(eq) {
      return (eq.items || []).filter((it) => it.check_type === 'STOCK');
    },
    getHistoryStockAndNumberDetails(h) {
      return (h.details || []).filter((d) => d.check_type === 'STOCK' || d.check_type === 'NUMBER');
    },
    getHistoryFailedDetails(h) {
      return (h.details || []).filter((d) => d.status === 'FAIL');
    },
    formatDate(d) {
      if (!d) return '';
      return new Date(d).toLocaleDateString('th-TH', { day: 'numeric', month: 'short', year: 'numeric' });
    },
    formatDateTime(dt) {
      if (!dt) return '';
      return new Date(dt.replace(' ', 'T')).toLocaleString('th-TH', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
    },
    async fetchInit() {
      this.loading = true;
      try {
        const res = await axios.get('/api-digital/lr_equipment/api.php', {
          params: { action: 'init', date: this.checkDate, shift_code: this.shiftCode }
        });
        if (res.data?.status === 'success') {
          this.equipments = res.data.equipments || [];
          this.history = res.data.history || [];
          this.notifyChannel = res.data.notify_channel || '';
          this.notifyChannels = res.data.notify_channels || [];
        }
      } catch (err) {
        Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถโหลดข้อมูลอุปกรณ์ห้องคลอดได้', 'error');
      } finally {
        this.loading = false;
      }
    },
    async quickPassAll(eq) {
      this.savingCheck = true;
      try {
        const details = (eq.items || []).map((it) => ({
          checklist_item_id: it.id,
          label: it.item_label,
          status: 'PASS',
          measured_value: '',
          remark: ''
        }));
        const res = await axios.post('/api-digital/lr_equipment/api.php', {
          action: 'save_check',
          check_date: this.checkDate,
          shift_code: this.shiftCode,
          equipment_id: eq.id,
          checker_id: Number(localStorage.getItem('user_id') || 0) || null,
          checker_name: this.currentCheckerName,
          note: '',
          details
        });
        if (res.data?.status === 'success') {
          Swal.fire({ icon: 'success', title: `บันทึก ${eq.code} ปกติทั้งหมดแล้ว`, timer: 1200, showConfirmButton: false });
          await this.fetchInit();
        }
      } catch (err) {
        Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถบันทึกผลตรวจได้', 'error');
      } finally {
        this.savingCheck = false;
      }
    },
    openCheckModal(eq) {
      this.activeCheckEquip = eq;
      const existingDetails = eq.current_session?.details || {};
      this.checkNote = eq.current_session?.note || '';
      this.checkDetailsForm = (eq.items || []).map((it) => {
        const prev = existingDetails[it.id] || {};
        const startQty = it.current_qty !== null && it.current_qty !== undefined
          ? Number(it.current_qty)
          : (it.target_qty !== null && it.target_qty !== undefined ? Number(it.target_qty) : null);
        return {
          checklist_item_id: it.id,
          label: it.item_label,
          check_type: it.check_type,
          unit_label: it.unit_label,
          min_val: it.min_val,
          max_val: it.max_val,
          target_qty: it.target_qty,
          start_qty: startQty,
          status: prev.status || 'PASS',
          measured_value: prev.measured_value || '',
          used_qty: prev.used_qty !== undefined && prev.used_qty !== null ? prev.used_qty : 0,
          remaining_qty: prev.remaining_qty !== undefined && prev.remaining_qty !== null ? prev.remaining_qty : (startQty ?? ''),
          remark: prev.remark || ''
        };
      });
    },
    onStockUsedChange(item) {
      if (item.start_qty !== null && item.start_qty !== undefined) {
        const used = Math.max(0, Number(item.used_qty) || 0);
        item.remaining_qty = Math.max(0, Number(item.start_qty) - used);
        this.evaluateStockItem(item);
      }
    },
    evaluateStockItem(item) {
      if (item.remaining_qty === '' || item.remaining_qty === null) return;
      const rem = Number(item.remaining_qty);
      if (Number.isNaN(rem)) return;
      if (item.min_val !== null && rem < item.min_val) {
        item.status = 'FAIL';
      } else {
        item.status = 'PASS';
      }
    },
    evaluateNumericItem(item) {
      if (item.measured_value === '' || item.measured_value === null) return;
      const val = Number(item.measured_value);
      if (Number.isNaN(val)) return;
      const outLow = item.min_val !== null && val < item.min_val;
      const outHigh = item.max_val !== null && val > item.max_val;
      item.status = outLow || outHigh ? 'FAIL' : 'PASS';
    },
    async submitDetailedCheck() {
      this.savingCheck = true;
      try {
        const res = await axios.post('/api-digital/lr_equipment/api.php', {
          action: 'save_check',
          check_date: this.checkDate,
          shift_code: this.shiftCode,
          equipment_id: this.activeCheckEquip.id,
          checker_id: Number(localStorage.getItem('user_id') || 0) || null,
          checker_name: this.currentCheckerName,
          note: this.checkNote,
          details: this.checkDetailsForm
        });
        if (res.data?.status === 'success') {
          this.activeCheckEquip = null;
          Swal.fire({ icon: 'success', title: 'บันทึกผลตรวจเรียบร้อยแล้ว', timer: 1300, showConfirmButton: false });
          await this.fetchInit();
        } else {
          Swal.fire('เกิดข้อผิดพลาด', res.data?.message || 'บันทึกไม่สำเร็จ', 'error');
        }
      } catch (err) {
        Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
      } finally {
        this.savingCheck = false;
      }
    },
    openEquipmentModal(eq = null) {
      if (eq) {
        this.equipForm = JSON.parse(JSON.stringify(eq));
      } else {
        this.equipForm = {
          id: 0,
          code: `LR-0${this.equipments.length + 1}`,
          name: '',
          category: 'ช่วยชีวิตฉุกเฉิน',
          frequency: 'SHIFT',
          location: 'ห้องคลอด (LR)',
          items: [{ item_label: '', check_type: 'PASS_FAIL', unit_label: '', min_val: null, max_val: null }]
        };
      }
      this.showEquipModal = true;
    },
    async saveEquipment() {
      if (!this.equipForm.code.trim() || !this.equipForm.name.trim()) {
        Swal.fire('กรอกข้อมูลไม่ครบ', 'กรุณาระบุรหัสและชื่ออุปกรณ์', 'warning');
        return;
      }
      const res = await axios.post('/api-digital/lr_equipment/api.php', {
        action: 'save_equipment',
        ...this.equipForm
      });
      if (res.data?.status === 'success') {
        this.showEquipModal = false;
        Swal.fire({ icon: 'success', title: 'บันทึกอุปกรณ์เรียบร้อย', timer: 1300, showConfirmButton: false });
        await this.fetchInit();
      } else {
        Swal.fire('เกิดข้อผิดพลาด', res.data?.message || 'บันทึกไม่สำเร็จ', 'error');
      }
    },
    async deleteEquipment(eq) {
      const cf = await Swal.fire({
        icon: 'warning',
        title: `ลบ ${eq.name}?`,
        showCancelButton: true,
        confirmButtonText: 'ลบ',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: '#dc2626'
      });
      if (!cf.isConfirmed) return;
      await axios.post('/api-digital/lr_equipment/api.php', { action: 'delete_equipment', id: eq.id });
      await this.fetchInit();
    },
    async saveNotifySettings() {
      await axios.post('/api-digital/lr_equipment/api.php', { action: 'save_settings', notify_channel: this.notifyChannel });
      Swal.fire({ icon: 'success', title: 'บันทึกการแจ้งเตือนแล้ว', timer: 1300, showConfirmButton: false });
    },
    async fetchMonthlyReport() {
      const res = await axios.get('/api-digital/lr_equipment/api.php', {
        params: { action: 'monthly_report', month: this.reportMonth, year: this.reportYear }
      });
      if (res.data?.status === 'success') {
        this.monthlyData = res.data;
      }
    },
    getMatrixCell(eqId, d, shift) {
      return this.monthlyData.matrix?.[eqId]?.[d]?.[shift] || null;
    },
    getMatrixTooltip(eqId, d, shift) {
      const c = this.getMatrixCell(eqId, d, shift);
      if (!c) return '';
      return `${c.status === 'NORMAL' ? 'พร้อมใช้' : 'พบปัญหา'} โดย ${c.checker}`;
    },
    openQrModal(eq) {
      this.qrEquip = eq;
    },
    qrUrl(eqId) {
      return `${window.location.origin}/lr-equipment-check?eq_id=${eqId}`;
    },
    printReport() {
      window.print();
    }
  }
};
</script>

<style scoped>
@media print {
  .no-print {
    display: none !important;
  }
}
</style>

