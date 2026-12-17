<template>
  <div class="dept-schedule-page container-fluid py-4 px-3 px-lg-4">
    <!-- Header Card -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 print-hide">
      <div class="card-body p-3 p-lg-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div class="d-flex align-items-center gap-3">
            <div class="header-icon-box">
              <i class="bi bi-calendar2-week-fill"></i>
            </div>
            <div>
              <h4 class="fw-bold mb-0 text-dark">ตารางเวรแต่ละกลุ่มงาน</h4>
              <small class="text-muted"
                >สร้างและจัดการตารางเวรแยกตามกลุ่มงาน พร้อมส่งออก Excel / พิมพ์ตารางเวร</small
              >
            </div>
          </div>

          <div class="d-flex flex-wrap align-items-center gap-2 print-hide">
            <button
              v-if="isSystemAdmin || canManageGroup"
              type="button"
              class="btn btn-sm rounded-pill px-3 fw-semibold"
              :class="viewMode === 'settings' ? 'btn-dark' : 'btn-outline-dark'"
              @click="viewMode = viewMode === 'settings' ? 'schedule' : 'settings'"
            >
              <i
                class="bi me-1"
                :class="viewMode === 'settings' ? 'bi-calendar3' : 'bi-list-ul'"
              ></i>
              {{ viewMode === 'settings' ? 'กลับหน้าตารางเวร' : 'รายชื่อกลุ่มงานทั้งหมด' }}
            </button>
            <button
              v-if="isSystemAdmin"
              type="button"
              class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold shadow-sm"
              @click="openGroupModal()"
            >
              <i class="bi bi-plus-circle me-1"></i> สร้างตารางเวรกลุ่มงาน
            </button>
            <button
              v-if="selectedGroup && canManageGroup"
              type="button"
              class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold"
              @click="openPermissionModal"
            >
              <i class="bi bi-shield-lock me-1"></i> ตั้งค่าสิทธิ์เข้าใช้
            </button>
            <button
              v-if="selectedGroup && canManageGroup"
              type="button"
              class="btn btn-outline-secondary btn-sm rounded-pill px-3"
              @click="openGroupModal(selectedGroup)"
            >
              <i class="bi bi-sliders me-1"></i> ตั้งค่าเวร/กลุ่มงาน
            </button>
            <button
              type="button"
              class="btn btn-light border btn-sm rounded-pill px-3 text-secondary"
              @click="$router.push('/home-backoffice')"
            >
              <i class="bi bi-house-fill me-1"></i> กลับหน้าเมนู
            </button>
          </div>
        </div>

        <!-- Filter & Controls Bar -->
        <div
          v-if="viewMode === 'schedule'"
          class="mt-3 pt-3 border-top print-hide"
        >
          <div class="row g-2 align-items-end">
            <div class="col-12 col-md-6 col-lg-5">
              <label class="form-label small fw-bold text-secondary mb-1">
                กลุ่มงาน / ตารางเวร
                <span v-if="groups.length > 0" class="text-primary fw-normal"
                  >({{ groups.length }} กลุ่มงาน)</span
                >
              </label>
              <select v-model="selectedGroupId" class="form-select" @change="fetchSchedule">
                <option value="" disabled>-- เลือกกลุ่มงาน --</option>
                <option v-for="g in groups" :key="g.id" :value="g.id">
                  {{ g.title }} ({{ g.department_name }})
                </option>
              </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
              <label class="form-label small fw-bold text-secondary mb-1">เดือน</label>
              <select v-model.number="selectedMonth" class="form-select" @change="fetchSchedule">
                <option v-for="(m, idx) in months" :key="idx" :value="idx + 1">{{ m }}</option>
              </select>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
              <label class="form-label small fw-bold text-secondary mb-1">ปี พ.ศ.</label>
              <select v-model.number="selectedYear" class="form-select" @change="fetchSchedule">
                <option v-for="y in yearOptions" :key="y" :value="y">{{ y + 543 }}</option>
              </select>
            </div>

            <div
              v-if="selectedGroup && canEditSchedule"
              class="col-12 col-lg-3 d-flex flex-wrap justify-content-lg-end align-items-center gap-2"
            >
              <button
                v-if="!isLocked"
                type="button"
                class="btn btn-outline-primary btn-sm rounded-pill px-3 text-nowrap"
                @click="copyPrevMonth"
                :disabled="loading"
                title="คัดลอกรูปแบบเวรจากเดือนก่อนหน้า"
              >
                <i class="bi bi-copy me-1"></i> คัดลอกเดือนก่อน
              </button>
              <button
                v-if="!isLocked"
                type="button"
                class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold text-nowrap"
                @click="toggleScheduleLock(true)"
                :disabled="togglingLock"
                title="ล็อกตารางเวรป้องกันการแก้ไขโดยไม่ตั้งใจ"
              >
                <span v-if="togglingLock" class="spinner-border spinner-border-sm me-1"></span>
                <i v-else class="bi bi-lock-fill me-1"></i>
                ล็อกตาราง
              </button>
            </div>
          </div>

          <!-- Document & Export Toolbar -->
          <div
            v-if="selectedGroup && members.length > 0"
            class="mt-2 px-3 py-2 rounded-3 bg-light border d-flex flex-wrap align-items-center justify-content-between gap-2"
          >
            <div class="small fw-bold text-secondary d-flex align-items-center gap-1">
              <i class="bi bi-file-earmark-check text-primary"></i>
              <span>เอกสารและรายงาน</span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <button
                type="button"
                class="btn btn-outline-primary btn-sm rounded-pill px-3 text-nowrap bg-white"
                @click="openEvidenceModal('request')"
              >
                <i class="bi bi-calendar-check me-1"></i> ตารางเวรขอขึ้น
              </button>
              <div
                v-if="otButtonGroups.length > 1"
                class="btn-group btn-group-sm shadow-xs"
                role="group"
                aria-label="สรุป OT เพื่อเบิก"
              >
                <button
                  v-for="grp in otButtonGroups"
                  :key="'ot-btn-' + grp.key"
                  type="button"
                  class="btn btn-outline-success fw-semibold text-nowrap bg-white"
                  :title="grp.title"
                  @click="openOtReportModal(grp.codes)"
                >
                  {{ grp.label }}
                </button>
              </div>
              <button
                v-else
                type="button"
                class="btn btn-outline-success btn-sm rounded-pill px-3 fw-semibold text-nowrap bg-white"
                @click="openOtReportModal(otButtonGroups[0]?.codes || [])"
              >
                <i class="bi bi-cash-coin me-1"></i> หลักฐานเบิกจ่าย
              </button>
              <button
                type="button"
                class="btn btn-outline-warning text-dark btn-sm rounded-pill px-3 text-nowrap bg-white"
                @click="openEvidenceModal('actual')"
              >
                <i class="bi bi-calendar2-week me-1"></i> ตารางเวรปฏิบัติงาน
              </button>
              <button
                type="button"
                class="btn btn-info text-white btn-sm rounded-pill px-3 text-nowrap"
                @click="openDutyMemoModal"
              >
                <i class="bi bi-file-earmark-text me-1"></i> บันทึกข้อความขอขึ้นเวร
              </button>
              <button
                type="button"
                class="btn btn-secondary btn-sm rounded-pill px-3 text-nowrap"
                @click="openEvidenceModal('performance')"
              >
                <i class="bi bi-clipboard-check me-1"></i> รายงานผลปฏิบัติงาน
              </button>
              <button
                type="button"
                class="btn btn-success btn-sm rounded-pill px-3 text-nowrap"
                @click="exportExcel"
              >
                <i class="bi bi-file-earmark-excel me-1"></i> Excel
              </button>
              <button
                type="button"
                class="btn btn-dark btn-sm rounded-pill px-3 text-nowrap"
                @click="openPrintModal"
              >
                <i class="bi bi-printer me-1"></i> พิมพ์ตารางเวร
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Settings View: All Department Schedule Groups Table (like InventorySettings) -->
    <div v-if="viewMode === 'settings'" class="card border-0 shadow-sm rounded-4 mb-4">
      <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
          <div>
            <h5 class="fw-bold text-dark mb-1">รายชื่อตารางเวรกลุ่มงานทั้งหมด</h5>
            <small class="text-muted"
              >เฉพาะผู้ดูแลระบบ (Admin) สามารถเพิ่มกลุ่มงานใหม่
              และผู้ดูแลกลุ่มงานสามารถตั้งค่าสิทธิ์เข้าถึงได้</small
            >
          </div>
          <button
            v-if="isSystemAdmin"
            type="button"
            class="btn btn-primary rounded-pill px-4 fw-semibold shadow-sm"
            @click="openGroupModal()"
          >
            <i class="bi bi-plus-lg me-1"></i> เพิ่มกลุ่มงานใหม่
          </button>
        </div>

        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th width="70">รหัส</th>
                <th>ชื่อตารางเวร / กลุ่มงาน</th>
                <th>แจ้งเตือน MOPH Notify</th>
                <th>รหัสเวร</th>
                <th class="text-center" width="100">จำนวนคน</th>
                <th class="text-center" width="150">ระดับสิทธิ์ของคุณ</th>
                <th class="text-end pe-3" width="230">จัดการ</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="groups.length === 0">
                <td colspan="7" class="text-center py-5 text-muted">ยังไม่มีตารางเวรกลุ่มงาน</td>
              </tr>
              <tr v-for="(g, idx) in groups" :key="g.id">
                <td>
                  <span class="badge bg-secondary rounded-2 px-2 py-1">{{
                    String(idx + 1).padStart(2, '0')
                  }}</span>
                </td>
                <td>
                  <div class="fw-bold text-dark">{{ g.title }}</div>
                  <small class="text-muted">{{ g.department_name }}</small>
                </td>
                <td>
                  <div v-if="g.notify_channel">
                    <span
                      class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1"
                    >
                      <i class="bi bi-bell-fill me-1"></i
                      >{{ getMophChannelLabel(g.notify_channel) }}
                    </span>
                    <div v-if="g.notify_enabled" class="small text-muted mt-1">
                      <i class="bi bi-clock me-1"></i>{{ formatNotifyDays(g.notify_days) }} เวลา
                      {{ g.notify_time || '08:00' }} น.
                    </div>
                  </div>
                  <small v-else class="text-muted">- ไม่แจ้งเตือน -</small>
                </td>
                <td>
                  <div class="d-flex flex-wrap gap-1">
                    <span
                      v-for="st in g.shift_types"
                      :key="st.code"
                      class="badge text-white"
                      :style="{ backgroundColor: st.color || '#4f46e5' }"
                    >
                      {{ st.code }}
                    </span>
                  </div>
                </td>
                <td class="text-center">
                  <span class="badge bg-light text-dark border rounded-pill px-2 py-1">
                    {{ g.member_count || 0 }} คน
                  </span>
                </td>
                <td class="text-center">
                  <span
                    v-if="isSystemAdmin || g.access_level === 'ADMIN'"
                    class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1"
                  >
                    <i class="bi bi-shield-check me-1"></i>
                    {{ isSystemAdmin ? 'ผู้ดูแลระบบ' : 'ผู้ดูแลกลุ่มงาน' }}
                  </span>
                  <span
                    v-else-if="g.access_level === 'STAFF'"
                    class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1"
                  >
                    <i class="bi bi-pencil-square me-1"></i> ผู้จัดเวร
                  </span>
                  <span v-else class="badge bg-light text-secondary border rounded-pill px-3 py-1">
                    <i class="bi bi-eye me-1"></i> ดูอย่างเดียว
                  </span>
                </td>
                <td class="text-end pe-3 text-nowrap">
                  <div class="d-inline-flex gap-1">
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-secondary rounded-3"
                      @click="openGroupSchedule(g)"
                      title="เปิดดูตารางเวร"
                    >
                      <i class="bi bi-calendar3"></i>
                    </button>
                    <button
                      v-if="isSystemAdmin || g.access_level === 'ADMIN'"
                      type="button"
                      class="btn btn-sm btn-outline-primary rounded-3"
                      @click="openGroupModal(g)"
                      title="แก้ไขกลุ่มงาน"
                    >
                      <i class="bi bi-pencil"></i>
                    </button>
                    <button
                      v-if="isSystemAdmin || g.access_level === 'ADMIN'"
                      type="button"
                      class="btn btn-sm btn-outline-info rounded-3 fw-semibold"
                      @click="openPermissionForGroup(g)"
                    >
                      <i class="bi bi-person-gear me-1"></i> สิทธิ์เข้าถึง
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Empty State when no group exists yet -->
    <div v-else-if="!loading && groups.length === 0" class="card border-0 shadow-sm rounded-4">
      <div class="card-body text-center py-5">
        <div class="empty-icon mx-auto mb-3">
          <i class="bi bi-calendar-plus fs-1 text-primary"></i>
        </div>
        <h5 class="fw-bold text-dark">
          {{
            isSystemAdmin ? 'ยังไม่มีตารางเวรกลุ่มงาน' : 'ยังไม่ได้รับสิทธิ์เข้าถึงตารางเวรกลุ่มงาน'
          }}
        </h5>
        <p class="text-muted mb-3">
          {{
            isSystemAdmin
              ? 'เริ่มต้นด้วยการสร้างตารางเวรสำหรับกลุ่มงานแรกของคุณ'
              : 'กรุณาติดต่อผู้ดูแลระบบหรือหัวหน้ากลุ่มงานเพื่อกำหนดสิทธิ์เข้าใช้งาน'
          }}
        </p>
        <button
          v-if="isSystemAdmin"
          type="button"
          class="btn btn-primary rounded-pill px-4 fw-semibold"
          @click="openGroupModal()"
        >
          <i class="bi bi-plus-circle me-1"></i> สร้างตารางเวรกลุ่มงาน
        </button>
      </div>
    </div>

    <!-- Active Group Workspace -->
    <template v-else-if="selectedGroup">
      <!-- Today's On-Call Banner -->
      <div
        v-if="isCurrentMonth && todayOnCall.length > 0"
        class="card border-0 shadow-sm rounded-4 mb-2 oncall-banner d-print-none print-hide"
      >
        <div class="card-body py-2 px-3">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2" style="min-width: 0; flex: 1">
              <span
                class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-semibold text-nowrap"
              >
                <i class="bi bi-broadcast me-1"></i> เวรประจำวันนี้ ({{ currentDay }}
                {{ months[selectedMonth - 1] }})
              </span>
              <div class="d-flex flex-wrap gap-2">
                <div
                  v-for="oc in todayOnCall"
                  :key="oc.member.id"
                  class="oncall-chip d-inline-flex align-items-center gap-2 py-1 px-2"
                >
                  <span class="shift-badge" :style="{ backgroundColor: getShiftColor(oc.shift) }">
                    {{ oc.shift }}
                  </span>
                  <span class="fw-semibold text-dark small">{{ oc.member.person_name }}</span>
                  <small v-if="oc.member.phone" class="text-muted font-monospace" style="font-size: 0.75rem">
                    <i class="bi bi-telephone me-1"></i>{{ oc.member.phone }}
                  </small>
                </div>
              </div>
            </div>
            <button
              v-if="selectedGroup?.notify_channel && canEditSchedule"
              type="button"
              class="btn btn-success btn-sm rounded-pill px-3 fw-semibold shadow-xs text-nowrap flex-shrink-0 print-hide"
              @click="sendTodayNotify"
              :disabled="sendingNotify"
            >
              <span v-if="sendingNotify" class="spinner-border spinner-border-sm me-1"></span>
              <i v-else class="bi bi-bell-fill me-1"></i>
              ส่งแจ้งเตือนเวรวันนี้ (MOPH)
            </button>
          </div>
        </div>
      </div>

      <!-- Locked Banner -->
      <div
        v-if="isLocked"
        class="alert alert-warning border border-warning-subtle rounded-4 shadow-sm mb-2 py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2 print-hide"
      >
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-lock-fill fs-5 text-warning-emphasis"></i>
          <div>
            <span class="fw-bold text-dark">ตารางเวรเดือนนี้ถูกล็อกไว้แล้ว</span>
            <span v-if="lockInfo?.locked_by" class="small text-muted ms-2">
              (ล็อกโดย: {{ lockInfo.locked_by }})
            </span>
          </div>
        </div>
        <button
          v-if="canEditSchedule"
          type="button"
          class="btn btn-warning btn-sm rounded-pill px-3 fw-bold text-dark"
          @click="toggleScheduleLock(false)"
          :disabled="togglingLock"
        >
          <i class="bi bi-unlock-fill me-1"></i> ปลดล็อกเพื่อแก้ไข
        </button>
      </div>

      <!-- Shift Brush & Member Toolbar -->
      <div v-if="canEditSchedule && !isLocked" class="card border-0 shadow-sm rounded-4 mb-4 print-hide">
        <div
          class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-3"
        >
          <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="small fw-bold text-secondary me-1">
              <i class="bi bi-brush-fill text-primary me-1"></i>เลือกเวรเพื่อคลิกลงตาราง:
            </span>
            <button
              v-for="st in selectedGroup.shift_types"
              :key="st.code"
              type="button"
              class="btn btn-sm rounded-pill px-3 fw-semibold brush-btn"
              :class="{ 'brush-active': activeBrush === st.code }"
              :style="
                activeBrush === st.code
                  ? { backgroundColor: st.color, color: '#fff', borderColor: st.color }
                  : { borderColor: st.color, color: st.color, backgroundColor: '#fff' }
              "
              @click="activeBrush = st.code"
            >
              <span class="me-1">{{ st.code }}</span>
              <small class="opacity-75">({{ st.label }})</small>
            </button>
            <button
              type="button"
              class="btn btn-sm rounded-pill px-3 fw-semibold"
              :class="activeBrush === '' ? 'btn-danger' : 'btn-outline-danger'"
              @click="activeBrush = ''"
            >
              <i class="bi bi-eraser me-1"></i> ล้างช่อง
            </button>
            <button
              type="button"
              class="btn btn-sm rounded-pill px-3 fw-semibold"
              :class="multiShiftMode ? 'btn-primary' : 'btn-outline-primary'"
              @click="toggleMultiShiftMode"
              title="เปิดเพื่อคลิกเพิ่มเวรควบในวันเดียวกันได้สูงสุด 3 เวร (เช่น ช/บ/ด)"
            >
              <i class="bi me-1" :class="multiShiftMode ? 'bi-layers-fill' : 'bi-layers'"></i>
              {{ multiShiftMode ? 'ลงเวรควบ: เปิด (สูงสุด 3 เวร/วัน)' : 'ลงเวรควบ (ช/บ/ด)' }}
            </button>
          </div>

          <div class="d-flex flex-wrap gap-2">
            <button
              type="button"
              class="btn btn-outline-success btn-sm rounded-pill px-3 fw-semibold"
              @click="openMemberRatesModal"
            >
              <i class="bi bi-sliders me-1"></i> จัดการเรท OT พนักงาน
            </button>
            <button
              type="button"
              class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold"
              @click="openAddMemberModal"
            >
              <i class="bi bi-person-plus-fill me-1"></i> เพิ่มเจ้าหน้าที่ในตารางเวร
            </button>
          </div>
        </div>
      </div>

      <!-- Schedule Table -->
      <div class="card border-0 shadow-sm rounded-4 overflow-hidden print-sheet">
        <!-- Official Print Header (Visible only when printing) -->
        <div class="d-none d-print-block text-center mb-2 pt-1">
          <h5 class="fw-bold mb-1 text-dark" style="font-size: 14pt">
            {{ selectedGroup.title }} โรงพยาบาลชานุมาน
          </h5>
          <div class="fw-semibold text-dark" style="font-size: 12pt">
            {{ selectedGroup.department_name }} • ประจำเดือน {{ months[selectedMonth - 1] }} พ.ศ.
            {{ selectedYear + 543 }}
          </div>
        </div>

        <div
          class="card-header bg-white border-bottom px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2 print-hide"
        >
          <div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <h5 class="fw-bold mb-0 text-dark">
                {{ selectedGroup.title }} — เดือน {{ months[selectedMonth - 1] }}
                {{ selectedYear + 543 }}
              </h5>
              <span
                v-if="!canEditSchedule"
                class="badge bg-light text-secondary border rounded-pill px-2 py-1 small"
              >
                <i class="bi bi-eye me-1"></i>โหมดดูข้อมูล (เฉพาะผู้ได้รับสิทธิ์จึงจะแก้ไขได้)
              </span>
            </div>
            <small class="text-muted"
              >{{ selectedGroup.department_name }} ({{ members.length }} คน)</small
            >
          </div>
          <div class="d-flex flex-wrap gap-2 small text-muted">
            <span
              v-for="st in selectedGroup.shift_types"
              :key="st.code"
              class="d-inline-flex align-items-center gap-1"
            >
              <span class="legend-dot" :style="{ backgroundColor: st.color }"></span>
              <span>{{ st.code }} = {{ st.label }}</span>
            </span>
          </div>
        </div>

        <div class="card-body p-0">
          <div v-if="loading" class="text-center py-5 text-muted">
            <div class="spinner-border text-primary mb-2" role="status"></div>
            <div>กำลังโหลดข้อมูลตารางเวร...</div>
          </div>

          <div v-else-if="members.length === 0" class="text-center py-5 text-muted">
            <i class="bi bi-people fs-1 d-block mb-2 opacity-50"></i>
            <div class="fw-semibold text-dark mb-1">ยังไม่มีรายชื่อเจ้าหน้าที่ในตารางเวรนี้</div>
            <p class="small mb-3">กดปุ่ม "เพิ่มเจ้าหน้าที่ในตารางเวร" เพื่อดึงรายชื่อจากแผนก</p>
            <button
              type="button"
              class="btn btn-primary btn-sm rounded-pill px-3"
              @click="openAddMemberModal"
            >
              <i class="bi bi-person-plus-fill me-1"></i> เพิ่มเจ้าหน้าที่
            </button>
          </div>

          <div v-else class="table-responsive print-table-wrap">
            <table class="table table-bordered align-middle mb-0 schedule-table">
              <thead>
                <tr>
                  <th class="text-center d-none d-print-table-cell" style="width: 34px">ลำดับ</th>
                  <th class="sticky-col text-start ps-3" style="min-width: 220px">ชื่อ - สกุล</th>
                  <th class="text-start ps-2 text-nowrap" style="min-width: 140px">ตำแหน่ง</th>
                  <th
                    v-for="day in daysInMonth"
                    :key="day"
                    class="text-center day-header"
                    :class="{
                      'is-today-col': isToday(day),
                      'is-weekend-col': isHolidayOrWeekend(day) && !isToday(day)
                    }"
                    :title="getHolidayName(day)"
                  >
                    <div class="day-num">{{ day }}</div>
                    <div class="day-name">{{ getThaiWeekdayShort(day) }}</div>
                  </th>
                  <th class="text-center total-col">รวม</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(m, idx) in members" :key="m.id">
                  <td class="text-center d-none d-print-table-cell">{{ idx + 1 }}</td>
                  <td class="sticky-col text-start ps-3">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                      <div>
                        <div class="fw-semibold text-dark text-nowrap">{{ m.person_name }}</div>
                        <small v-if="m.phone" class="text-muted font-monospace print-hide">
                          <i class="bi bi-telephone me-1"></i>{{ m.phone }}
                        </small>
                      </div>
                      <div
                        v-if="canEditSchedule && !isLocked"
                        class="d-inline-flex align-items-center gap-1 print-hide"
                      >
                        <button
                          type="button"
                          class="btn btn-link text-secondary p-0 opacity-50 hover-opacity-100"
                          :disabled="idx === 0"
                          @click="moveMember(idx, -1)"
                          title="เลื่อนขึ้น"
                        >
                          <i class="bi bi-arrow-up-short fs-5"></i>
                        </button>
                        <button
                          type="button"
                          class="btn btn-link text-secondary p-0 opacity-50 hover-opacity-100"
                          :disabled="idx === members.length - 1"
                          @click="moveMember(idx, 1)"
                          title="เลื่อนลง"
                        >
                          <i class="bi bi-arrow-down-short fs-5"></i>
                        </button>
                        <button
                          type="button"
                          class="btn btn-link text-danger p-0 opacity-50 hover-opacity-100"
                          @click="removeMember(m)"
                          title="นำออกจากตารางเวร"
                        >
                          <i class="bi bi-x-circle"></i>
                        </button>
                      </div>
                    </div>
                  </td>

                  <td class="text-start ps-2 small text-muted text-nowrap">{{ m.position_name || '-' }}</td>

                  <td
                    v-for="day in daysInMonth"
                    :key="day"
                    class="text-center day-cell"
                    :class="{
                      'cursor-pointer': canEditSchedule && !isLocked,
                      'is-today-col': isToday(day),
                      'is-weekend-col': isHolidayOrWeekend(day) && !isToday(day)
                    }"
                    @click="canEditSchedule && !isLocked && toggleCell(m, day)"
                  >
                    <div
                      v-if="m.duties && m.duties[String(day)]"
                      class="d-inline-flex flex-column align-items-center"
                      style="gap: 2px; line-height: 1"
                    >
                      <span
                        v-for="sc in parseShiftCodes(m.duties[String(day)])"
                        :key="sc"
                        class="duty-pill"
                        :class="{ 'duty-pill-mini': parseShiftCodes(m.duties[String(day)]).length > 1 }"
                        :style="{ backgroundColor: getShiftColor(sc) }"
                      >
                        {{ sc }}
                      </span>
                    </div>
                  </td>

                  <td class="text-center fw-bold text-primary total-col" :title="`ทำงาน ${countMemberShifts(m)} วัน / OT ${countMemberOtShifts(m)} วัน`">
                    <div>{{ countMemberShifts(m) }}</div>
                    <div v-if="countMemberOtShifts(m) > 0" class="text-success fw-semibold" style="font-size: 0.65rem; line-height: 1">
                      OT {{ countMemberOtShifts(m) }}
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Official Print Footer: Legend & Signatures (Visible only when printing) -->
          <div class="d-none d-print-block mt-3 px-2 print-footer">
            <div class="mb-3" style="font-size: 10pt">
              <div>
                <strong>หมายเหตุ :</strong>
                <span v-for="st in selectedGroup.shift_types" :key="'leg-' + st.code" class="ms-3">
                  <strong>{{ st.code }}</strong> = {{ st.label }}
                </span>
              </div>
              <div v-if="printNote && printNote.trim()" class="mt-1 ps-4" style="white-space: pre-line;">
                {{ printNote }}
              </div>
            </div>
            <div
              class="row mt-4 text-center g-2 align-items-start"
              style="font-size: 9.5pt; line-height: 1.4"
            >
              <div class="col-4">
                <div class="text-nowrap mb-1">
                  (ลงชื่อ).................................................... ผู้จัดตารางเวร
                </div>
                <div class="text-nowrap">({{ displaySchedulerName }})</div>
                <div v-if="displaySchedulerPosition">{{ displaySchedulerPosition }}</div>
                <div>ผู้จัดตารางเวรปฏิบัติงาน</div>
              </div>
              <div class="col-4">
                <div class="text-nowrap mb-1">
                  (ลงชื่อ).............................................................
                  ผู้ขออนุมัติตารางเวร
                </div>
                <div class="text-nowrap">
                  ({{ displayLeaderName }})
                </div>
                <div v-if="displayLeaderPosition">{{ displayLeaderPosition }}</div>
                <div v-if="displayLeaderRole">{{ displayLeaderRole }}</div>
              </div>
              <div class="col-4">
                <div class="text-nowrap mb-1">
                  (ลงชื่อ).......................................................... ผู้อนุมัติ
                </div>
                <div class="text-nowrap">(นายธนากร คนเพียร)</div>
                <div>นายแพทย์ชำนาญการ รักษาการในตำแหน่ง</div>
                <div>ผู้อำนวยการโรงพยาบาลชานุมาน</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- Modal: Before Print Note -->
    <div v-if="showPrintModal" class="modal-backdrop fade show no-print"></div>
    <div v-if="showPrintModal" class="modal fade show d-block no-print" tabindex="-1">
      <div class="modal-dialog modal-lg modal-dialog-centered" style="max-width: 780px;">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header border-bottom px-4 py-3">
            <h5 class="modal-title fw-bold">
              <i class="bi bi-printer text-primary me-2"></i>ตั้งค่าก่อนพิมพ์ตารางเวร
            </h5>
            <button type="button" class="btn-close" @click="showPrintModal = false"></button>
          </div>
          <div class="modal-body p-4">
            <div v-if="selectedGroup && selectedGroup.shift_types?.length" class="mb-3 p-3 rounded-3 bg-light border small">
              <div class="fw-bold text-secondary mb-1">คำอธิบายเวร (แสดงอัตโนมัติ):</div>
              <div>
                <span v-for="st in selectedGroup.shift_types" :key="'pm-' + st.code" class="me-3">
                  <strong>{{ st.code }}</strong> = {{ st.label }}
                </span>
              </div>
            </div>
            <div class="mb-3 p-3 rounded-3 bg-light border">
              <div class="fw-bold small text-secondary mb-2">
                <i class="bi bi-person-badge me-1 text-primary"></i>ผู้ขออนุมัติตารางเวร (หัวหน้ากลุ่มงาน)
              </div>
              <div class="row g-2">
                <div class="col-md-4">
                  <label class="form-label small text-muted mb-1">ชื่อ - สกุล</label>
                  <input type="text" class="form-control form-control-sm" v-model="printLeaderForm.name" placeholder="ชื่อหัวหน้ากลุ่มงาน" />
                </div>
                <div class="col-md-4">
                  <label class="form-label small text-muted mb-1">ตำแหน่งสายงาน</label>
                  <input type="text" class="form-control form-control-sm" v-model="printLeaderForm.pos" placeholder="เช่น นายแพทย์ชำนาญการ รักษาการในตำแหน่ง" />
                </div>
                <div class="col-md-4">
                  <label class="form-label small text-muted mb-1">ตำแหน่งบริหาร</label>
                  <input type="text" class="form-control form-control-sm" v-model="printLeaderForm.role" placeholder="เช่น หัวหน้ากลุ่มงานบริหารทั่วไป" />
                </div>
              </div>
            </div>
            <div>
              <label class="form-label fw-bold small">
                <i class="bi bi-chat-left-text me-1 text-primary"></i>หมายเหตุเพิ่มเติม (ก่อนพิมพ์)
              </label>
              <textarea
                class="form-control"
                rows="7"
                v-model="printNote"
                placeholder="พิมพ์หมายเหตุเพิ่มเติมที่ต้องการให้แสดงท้ายตารางเวร (ถ้ามี)..."
              ></textarea>
              <div class="form-text small text-muted">
                ระบบจะจำหมายเหตุนี้ไว้ให้สำหรับกลุ่มงานนี้ในครั้งถัดไป สามารถแก้ไขหรือลบออกได้ตลอดเวลา
              </div>
            </div>
          </div>
          <div class="modal-footer border-top px-4 py-3 d-flex justify-content-between">
            <button
              v-if="printNote"
              type="button"
              class="btn btn-outline-danger btn-sm rounded-pill px-3"
              @click="printNote = ''"
            >
              ล้างหมายเหตุ
            </button>
            <span v-else></span>
            <div class="d-flex gap-2">
              <button type="button" class="btn btn-light rounded-pill px-4" @click="showPrintModal = false">
                ยกเลิก
              </button>
              <button type="button" class="btn btn-dark rounded-pill px-4 fw-bold" @click="confirmPrintPage">
                <i class="bi bi-printer me-1"></i> สั่งพิมพ์เลย
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Create / Edit Group -->
    <div v-if="showGroupModal" class="modal-backdrop fade show"></div>
    <div v-if="showGroupModal" class="modal fade show d-block" tabindex="-1">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header border-bottom px-4 py-3">
            <h5 class="modal-title fw-bold">
              <i class="bi bi-calendar2-plus text-primary me-2"></i>
              {{ groupForm.id ? 'แก้ไขตารางเวรกลุ่มงาน' : 'สร้างตารางเวรกลุ่มงานใหม่' }}
            </h5>
            <button type="button" class="btn-close" @click="showGroupModal = false"></button>
          </div>
          <div class="modal-body p-4">
            <!-- Summary of already created groups -->
            <div
              v-if="!groupForm.id && groups.length > 0"
              class="mb-3 p-3 rounded-3 bg-light border"
            >
              <div class="small fw-bold text-secondary mb-2">
                <i class="bi bi-check-circle-fill text-success me-1"></i>
                กลุ่มงานที่สร้างตารางเวรแล้ว ({{ groups.length }} กลุ่มงาน):
              </div>
              <div class="d-flex flex-wrap gap-1">
                <span
                  v-for="g in groups"
                  :key="g.id"
                  class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1"
                >
                  <i class="bi bi-check2 me-1"></i>{{ g.department_name }}
                </span>
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label fw-bold small">เลือกกลุ่มงาน / แผนก *</label>
                <select
                  v-model="groupForm.department_id"
                  class="form-select"
                  @change="onSelectDepartment"
                >
                  <option value="">-- เลือกกลุ่มงานจากระบบ --</option>
                  <option
                    v-for="d in departments"
                    :key="d.HR_DEPARTMENT_SUB_ID"
                    :value="d.HR_DEPARTMENT_SUB_ID"
                  >
                    {{ hasDepartmentSchedule(d.HR_DEPARTMENT_SUB_ID) ? '✓ [สร้างแล้ว] ' : ''
                    }}{{ d.HR_DEPARTMENT_SUB_NAME }}
                  </option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold small">ชื่อกลุ่มงานที่แสดง *</label>
                <input
                  type="text"
                  class="form-control"
                  v-model="groupForm.department_name"
                  placeholder="เช่น กลุ่มงานเภสัชกรรม"
                />
              </div>
              <div class="col-12">
                <label class="form-label fw-bold small">ชื่อตารางเวร *</label>
                <input
                  type="text"
                  class="form-control"
                  v-model="groupForm.title"
                  placeholder="เช่น ตารางเวรนอกเวลากลุ่มงานเภสัชกรรม"
                />
              </div>
              <!-- Scheduler Signature Settings -->
              <div class="col-12">
                <div class="border rounded-3 p-3 bg-light-subtle">
                  <div class="fw-bold small mb-2">
                    <i class="bi bi-pen me-1 text-primary"></i>ผู้จัดตารางเวร
                    (สำหรับลงนามในหน้าพิมพ์)
                  </div>
                  <div class="mb-2" v-if="schedulerStaffOptions.length > 0">
                    <select
                      class="form-select form-select-sm"
                      :value="selectedSchedulerStaffId"
                      @change="onSelectSchedulerStaff($event.target.value)"
                    >
                      <option value="">-- เลือกรายชื่อจากกลุ่มงาน (หรือกรอกเองด้านล่าง) --</option>
                      <option
                        v-for="s in schedulerStaffOptions"
                        :key="'sch-' + s.ID"
                        :value="String(s.ID)"
                      >
                        {{ s.FULLNAME }}{{ s.HR_POSITION_NAME ? ` (${s.HR_POSITION_NAME})` : '' }}
                      </option>
                    </select>
                  </div>
                  <div class="row g-2">
                    <div class="col-md-6">
                      <input
                        type="text"
                        class="form-control form-control-sm"
                        v-model="groupForm.scheduler_name"
                        placeholder="ชื่อ-สกุล ผู้จัดตารางเวร (เว้นว่าง = ใช้ชื่อผู้ล็อกอิน)"
                      />
                    </div>
                    <div class="col-md-6">
                      <input
                        type="text"
                        class="form-control form-control-sm"
                        v-model="groupForm.scheduler_position"
                        placeholder="ตำแหน่ง (เช่น นักวิชาการสาธารณสุขปฏิบัติการ)"
                      />
                    </div>
                  </div>
                </div>
              </div>

              <div class="col-12">
                <label class="form-label fw-bold small">
                  <i class="bi bi-bell-fill text-success me-1"></i>ช่องทางแจ้งเตือน MOPH Notify
                  (Channel)
                </label>
                <div class="d-flex gap-2">
                  <select class="form-select" v-model="groupForm.notify_channel">
                    <option value="">-- ไม่ส่งแจ้งเตือน --</option>
                    <option
                      v-for="ch in mophChannels"
                      :key="ch.channel_code"
                      :value="ch.channel_code"
                    >
                      {{ ch.channel_name }} ({{ ch.channel_code }})
                    </option>
                  </select>
                  <button
                    v-if="groupForm.notify_channel"
                    type="button"
                    class="btn btn-outline-success text-nowrap fw-semibold px-3"
                    @click="testNotifyChannel"
                    :disabled="sendingNotify"
                  >
                    <span v-if="sendingNotify" class="spinner-border spinner-border-sm me-1"></span>
                    <i v-else class="bi bi-send-check me-1"></i>
                    ทดสอบส่ง
                  </button>
                </div>
              </div>

              <!-- Auto Notify Schedule (Days & Time) -->
              <div v-if="groupForm.notify_channel" class="col-12">
                <div class="border rounded-3 p-3 bg-light-subtle">
                  <div
                    class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2"
                  >
                    <div class="form-check form-switch mb-0">
                      <input
                        class="form-check-input"
                        type="checkbox"
                        id="deptNotifyEnabled"
                        v-model="groupForm.notify_enabled"
                      />
                      <label class="form-check-label fw-bold small" for="deptNotifyEnabled">
                        เปิดแจ้งเตือนเวรอัตโนมัติ (ตามวันและเวลาที่กำหนด)
                      </label>
                    </div>
                    <div v-if="groupForm.notify_enabled" class="d-flex gap-1">
                      <button
                        type="button"
                        class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-0"
                        style="font-size: 0.72rem"
                        @click="groupForm.notify_days = [1, 2, 3, 4, 5, 6, 7]"
                      >
                        ทุกวัน
                      </button>
                      <button
                        type="button"
                        class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-0"
                        style="font-size: 0.72rem"
                        @click="groupForm.notify_days = [1, 2, 3, 4, 5]"
                      >
                        จ-ศ
                      </button>
                    </div>
                  </div>

                  <div v-if="groupForm.notify_enabled" class="row g-2 align-items-center mt-1">
                    <div class="col-12 col-md-8">
                      <label class="form-label small text-muted mb-1">วันที่ต้องการแจ้งเตือน</label>
                      <div class="d-flex flex-wrap gap-1">
                        <button
                          v-for="wd in weekdayOptions"
                          :key="wd.val"
                          type="button"
                          class="btn btn-sm rounded-pill px-2 fw-semibold"
                          :class="
                            groupForm.notify_days.includes(wd.val)
                              ? 'btn-success'
                              : 'btn-outline-secondary bg-white'
                          "
                          @click="toggleNotifyDay(wd.val)"
                        >
                          {{ wd.label }}
                        </button>
                      </div>
                    </div>
                    <div class="col-12 col-md-4">
                      <label class="form-label small text-muted mb-1">เวลาที่แจ้งเตือน</label>
                      <input
                        type="time"
                        class="form-control form-control-sm"
                        v-model="groupForm.notify_time"
                      />
                    </div>
                    <div class="col-12 mt-2 pt-2 border-top">
                      <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small text-muted mb-0">เวรที่ต้องการแจ้งเตือน</label>
                        <div class="d-flex gap-1">
                          <button
                            type="button"
                            class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-0"
                            style="font-size: 0.72rem"
                            @click="selectAllNotifyShifts"
                          >
                            ทั้งหมด
                          </button>
                          <button
                            type="button"
                            class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-0"
                            style="font-size: 0.72rem"
                            @click="selectOtNotifyShifts"
                          >
                            เฉพาะคิด OT
                          </button>
                        </div>
                      </div>
                      <div class="d-flex flex-wrap gap-1">
                        <button
                          v-for="(st, sIdx) in groupForm.shift_types.filter((s) => String(s.code || '').trim() !== '')"
                          :key="'ns-' + sIdx"
                          type="button"
                          class="btn btn-sm rounded-pill px-2 fw-semibold"
                          :class="
                            groupForm.notify_shift_codes.includes(st.code)
                              ? 'btn-success'
                              : 'btn-outline-secondary bg-white'
                          "
                          @click="toggleNotifyShiftCode(st.code)"
                        >
                          {{ st.code }}<span v-if="st.label && st.label !== st.code" class="ms-1 fw-normal opacity-75">({{ st.label }})</span>
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="border rounded-3 p-3 bg-light-subtle">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="form-label fw-bold small mb-0">รหัสเวรที่ใช้ในกลุ่มงานนี้</label>
                <button
                  type="button"
                  class="btn btn-sm btn-outline-primary rounded-pill px-2"
                  @click="addShiftTypeRow"
                >
                  <i class="bi bi-plus me-1"></i> เพิ่มรหัสเวร
                </button>
              </div>
              <div class="text-muted mb-2" style="font-size: 0.78rem">
                * ช่อง <b>จับคู่กลุ่ม OT</b>: พิมพ์ชื่อกลุ่มเดียวกัน (เช่น <code>2</code>) เพื่อให้รหัสเวรนั้นออกปุ่มสรุป OT เดียวกัน และกำหนด <b>ราคา/เวร</b> แยกตามรหัสเวรได้
              </div>
              <div
                v-for="(st, idx) in groupForm.shift_types"
                :key="idx"
                class="row g-2 align-items-center mb-2"
              >
                <div class="col-3 col-md-1">
                  <input
                    type="text"
                    class="form-control form-control-sm"
                    v-model="st.code"
                    placeholder="รหัส"
                  />
                </div>
                <div class="col-6 col-md-3">
                  <input
                    type="text"
                    class="form-control form-control-sm"
                    v-model="st.label"
                    placeholder="ความหมาย (เช่น เวรเช้า)"
                  />
                </div>
                <div class="col-3 col-md-1">
                  <input
                    type="color"
                    class="form-control form-control-color form-control-sm w-100"
                    v-model="st.color"
                  />
                </div>
                <div class="col-4 col-md-2">
                  <div class="form-check form-switch mb-0 d-flex align-items-center gap-1">
                    <input
                      class="form-check-input mt-0"
                      type="checkbox"
                      role="switch"
                      :id="'shiftOtSwitch-' + idx"
                      v-model="st.is_ot"
                    />
                    <label
                      class="form-check-label small fw-semibold"
                      :class="st.is_ot ? 'text-success' : 'text-muted'"
                      :for="'shiftOtSwitch-' + idx"
                    >
                      {{ st.is_ot ? 'คิด OT' : 'ไม่คิด OT' }}
                    </label>
                  </div>
                </div>
                <div class="col-4 col-md-2">
                  <input
                    type="text"
                    class="form-control form-control-sm"
                    v-model="st.ot_group"
                    :disabled="!st.is_ot"
                    placeholder="กลุ่ม OT (เช่น 2)"
                    title="ตั้งชื่อกลุ่มเดียวกันเพื่อจับคู่ออกปุ่ม OT เดียวกัน"
                  />
                </div>
                <div class="col-3 col-md-2">
                  <div class="input-group input-group-sm">
                    <input
                      type="number"
                      min="0"
                      step="10"
                      class="form-control text-end"
                      v-model.number="st.ot_rate"
                      :disabled="!st.is_ot"
                      placeholder="ราคา"
                      title="อัตราค่าตอบแทนต่อเวร (บาท)"
                    />
                    <span class="input-group-text">฿</span>
                  </div>
                </div>
                <div class="col-1 text-end">
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-danger"
                    @click="groupForm.shift_types.splice(idx, 1)"
                    :disabled="groupForm.shift_types.length <= 1"
                  >
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer border-top px-4 py-3 justify-content-between">
            <button
              v-if="groupForm.id"
              type="button"
              class="btn btn-outline-danger rounded-pill px-3"
              @click="deleteGroup"
            >
              <i class="bi bi-trash me-1"></i> ลบกลุ่มตารางเวรนี้
            </button>
            <div v-else></div>
            <div class="d-flex gap-2">
              <button
                type="button"
                class="btn btn-light border rounded-pill px-4"
                @click="showGroupModal = false"
              >
                ยกเลิก
              </button>
              <button
                type="button"
                class="btn btn-primary rounded-pill px-4 fw-semibold"
                @click="saveGroup"
                :disabled="saving"
              >
                <i class="bi bi-save me-1"></i> บันทึก
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Add Members -->
    <div v-if="showMemberModal" class="modal-backdrop fade show"></div>
    <div v-if="showMemberModal" class="modal fade show d-block" tabindex="-1">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header border-bottom px-4 py-3">
            <h5 class="modal-title fw-bold">
              <i class="bi bi-person-plus-fill text-primary me-2"></i>เพิ่มเจ้าหน้าที่ในตารางเวร
            </h5>
            <button type="button" class="btn-close" @click="showMemberModal = false"></button>
          </div>
          <div class="modal-body p-4">
            <div class="row g-2 mb-3 align-items-center">
              <div class="col-md-7">
                <input
                  type="text"
                  class="form-control"
                  v-model="staffSearch"
                  placeholder="ค้นหาชื่อ-สกุล หรือแผนก..."
                />
              </div>
              <div class="col-md-5">
                <div class="form-check form-switch">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    id="showAllHospitalStaff"
                    v-model="showAllStaff"
                  />
                  <label class="form-check-label small fw-semibold" for="showAllHospitalStaff">
                    แสดงเจ้าหน้าที่ทุกแผนก
                  </label>
                </div>
              </div>
            </div>

            <div class="border rounded-3 p-2" style="max-height: 280px; overflow-y: auto">
              <div
                v-if="filteredStaffOptions.length === 0"
                class="text-center py-4 text-muted small"
              >
                ไม่พบรายชื่อเจ้าหน้าที่ (ลองเปิด "แสดงเจ้าหน้าที่ทุกแผนก")
              </div>
              <label
                v-for="s in filteredStaffOptions"
                :key="s.ID"
                class="d-flex align-items-center justify-content-between p-2 rounded-2 staff-option cursor-pointer"
              >
                <div class="d-flex align-items-center gap-2">
                  <input
                    type="checkbox"
                    class="form-check-input mt-0"
                    :value="s"
                    v-model="selectedStaffToAdd"
                  />
                  <div>
                    <div class="fw-semibold text-dark small">{{ s.FULLNAME }}</div>
                    <small class="text-muted">{{ s.HR_DEPARTMENT_SUB_NAME || '-' }}</small>
                  </div>
                </div>
                <small class="text-muted font-monospace">{{ s.HR_PHONE || '' }}</small>
              </label>
            </div>

            <!-- Manual fallback -->
            <div class="mt-3 pt-3 border-top">
              <label class="form-label small fw-bold text-secondary">หรือเพิ่มชื่อด้วยตนเอง</label>
              <div class="row g-2">
                <div class="col-md-6">
                  <input
                    type="text"
                    class="form-control form-control-sm"
                    v-model="manualMemberName"
                    placeholder="ชื่อ - สกุล"
                  />
                </div>
                <div class="col-md-4">
                  <input
                    type="text"
                    class="form-control form-control-sm"
                    v-model="manualMemberPhone"
                    placeholder="เบอร์โทร (ถ้ามี)"
                  />
                </div>
                <div class="col-md-2">
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-primary w-100"
                    @click="addManualMember"
                  >
                    เพิ่ม
                  </button>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer border-top px-4 py-3">
            <button
              type="button"
              class="btn btn-light border rounded-pill px-4"
              @click="showMemberModal = false"
            >
              ปิด
            </button>
            <button
              type="button"
              class="btn btn-primary rounded-pill px-4 fw-semibold"
              @click="confirmAddMembers"
              :disabled="selectedStaffToAdd.length === 0 || saving"
            >
              เพิ่มที่เลือก ({{ selectedStaffToAdd.length }} คน)
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Group User Permissions -->
    <div v-if="showPermissionModal" class="modal-backdrop fade show"></div>
    <div v-if="showPermissionModal" class="modal fade show d-block" tabindex="-1">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header border-bottom px-4 py-3">
            <h5 class="modal-title fw-bold">
              <i class="bi bi-shield-lock-fill text-primary me-2"></i>ตั้งค่าสิทธิ์ผู้เข้าใช้ —
              {{ selectedGroup?.title }}
            </h5>
            <button type="button" class="btn-close" @click="showPermissionModal = false"></button>
          </div>
          <div class="modal-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <small class="text-muted">
                แสดงรายชื่อใน:
                <strong class="text-dark">{{ selectedGroup?.department_name }}</strong>
              </small>
              <div class="form-check form-switch mb-0">
                <input
                  class="form-check-input"
                  type="checkbox"
                  id="showAllPermStaffSwitch"
                  v-model="showAllPermStaff"
                />
                <label class="form-check-label small fw-semibold" for="showAllPermStaffSwitch">
                  แสดงเจ้าหน้าที่ทุกแผนก
                </label>
              </div>
            </div>
            <div class="row g-2 align-items-end mb-3 pb-3 border-bottom">
              <div class="col-md-5">
                <label class="form-label small fw-bold">ค้นหาและเลือกผู้ใช้งาน</label>
                <input
                  type="text"
                  class="form-control form-control-sm mb-1"
                  v-model="permUserSearch"
                  placeholder="พิมพ์ชื่อเพื่อกรอง..."
                />
                <select v-model="permForm.target_user_id" class="form-select form-select-sm">
                  <option value="">-- เลือกเจ้าหน้าที่ --</option>
                  <option v-for="s in filteredPermStaffOptions" :key="s.ID" :value="s.ID">
                    {{ s.FULLNAME }}
                    {{ s.HR_DEPARTMENT_SUB_NAME ? `(${s.HR_DEPARTMENT_SUB_NAME})` : '' }}
                  </option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-bold">ระดับสิทธิ์</label>
                <select v-model="permForm.access_level" class="form-select form-select-sm">
                  <option value="ADMIN">ADMIN (จัดการ/ตั้งค่า/กำหนดสิทธิ์ได้)</option>
                  <option value="STAFF">STAFF (ลงเวร/เพิ่มรายชื่อได้)</option>
                  <option value="VIEWER">VIEWER (ดู/พิมพ์อย่างเดียว)</option>
                </select>
              </div>
              <div class="col-md-3">
                <button
                  type="button"
                  class="btn btn-primary btn-sm w-100 rounded-pill fw-semibold"
                  @click="saveGroupUserPermission"
                  :disabled="!permForm.target_user_id || saving"
                >
                  <i class="bi bi-plus-circle me-1"></i> เพิ่มสิทธิ์
                </button>
              </div>
            </div>

            <div class="table-responsive" style="max-height: 280px; overflow-y: auto">
              <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th>ชื่อ - สกุล</th>
                    <th width="210">ระดับสิทธิ์</th>
                    <th width="60" class="text-center">ลบ</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-if="groupUsers.length === 0">
                    <td colspan="3" class="text-center py-4 text-muted small">
                      ยังไม่มีผู้ใช้งานที่ถูกกำหนดสิทธิ์เฉพาะกลุ่มนี้ (ผู้ดูแลระบบหลักเข้าได้ทุกคน)
                    </td>
                  </tr>
                  <tr v-for="u in groupUsers" :key="u.id">
                    <td class="fw-semibold small">{{ u.user_name }}</td>
                    <td>
                      <select
                        class="form-select form-select-sm"
                        :value="u.access_level"
                        @change="updateGroupUserLevel(u, $event.target.value)"
                      >
                        <option value="ADMIN">ADMIN</option>
                        <option value="STAFF">STAFF</option>
                        <option value="VIEWER">VIEWER</option>
                      </select>
                    </td>
                    <td class="text-center">
                      <button
                        type="button"
                        class="btn btn-sm btn-outline-danger py-0 px-2"
                        @click="removeGroupUserPermission(u)"
                      >
                        <i class="bi bi-trash"></i>
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
          <div class="modal-footer border-top px-4 py-3">
            <button
              type="button"
              class="btn btn-light border rounded-pill px-4"
              @click="showPermissionModal = false"
            >
              ปิด
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Duty Request Memo (บันทึกข้อความขอขึ้นเวร) -->
    <div v-if="showDutyMemoModal" class="modal-backdrop fade show"></div>
    <div
      v-if="showDutyMemoModal"
      class="modal fade show d-block duty-memo-modal-root"
      tabindex="-1"
      @click.self="showDutyMemoModal = false"
    >
      <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header border-bottom px-4 py-3">
            <h5 class="modal-title fw-bold">
              <i class="bi bi-file-earmark-text text-primary me-2"></i>บันทึกข้อความขอขึ้นเวร
            </h5>
            <button type="button" class="btn-close" @click="showDutyMemoModal = false"></button>
          </div>
          <div class="modal-body p-4 bg-light">
            <div class="row g-3">
              <!-- Left: Editable Memo Settings -->
              <div class="col-lg-4 duty-memo-sidebar">
                <div class="card border-0 shadow-sm rounded-4">
                  <div class="card-body p-3">
                    <h6 class="fw-bold text-primary mb-3">
                      <i class="bi bi-sliders me-1"></i>ตั้งค่าข้อความ
                    </h6>
                    <div class="mb-2">
                      <label class="form-label small fw-bold mb-1">ส่วนราชการ</label>
                      <input
                        type="text"
                        class="form-control form-control-sm"
                        v-model="dutyMemoForm.agency"
                      />
                    </div>
                    <div class="row g-2 mb-2">
                      <div class="col-6">
                        <label class="form-label small fw-bold mb-1">ที่</label>
                        <input
                          type="text"
                          class="form-control form-control-sm"
                          v-model="dutyMemoForm.docNo"
                        />
                      </div>
                      <div class="col-6">
                        <label class="form-label small fw-bold mb-1">วันที่</label>
                        <input
                          type="date"
                          class="form-control form-control-sm"
                          v-model="dutyMemoForm.docDate"
                        />
                      </div>
                    </div>
                    <div class="mb-2">
                      <label class="form-label small fw-bold mb-1">เรื่อง</label>
                      <input
                        type="text"
                        class="form-control form-control-sm"
                        v-model="dutyMemoForm.subject"
                      />
                    </div>
                    <div class="mb-2">
                      <label class="form-label small fw-bold mb-1"
                        >เหตุผลความจำเป็น (ย่อหน้า 1)</label
                      >
                      <textarea
                        class="form-control form-control-sm"
                        rows="4"
                        v-model="dutyMemoForm.reason"
                      ></textarea>
                    </div>
                    <div class="row g-2 mb-2">
                      <div class="col-4">
                        <label class="form-label small fw-bold mb-1"
                          >ผู้เสนอ (หัวหน้ากลุ่มงาน)</label
                        >
                        <input
                          type="text"
                          class="form-control form-control-sm"
                          v-model="dutyMemoForm.leaderName"
                        />
                      </div>
                      <div class="col-4">
                        <label class="form-label small fw-bold mb-1">ตำแหน่งสายงาน</label>
                        <input
                          type="text"
                          class="form-control form-control-sm"
                          v-model="dutyMemoForm.leaderPos"
                        />
                      </div>
                      <div class="col-4">
                        <label class="form-label small fw-bold mb-1">ตำแหน่งบริหาร</label>
                        <input
                          type="text"
                          class="form-control form-control-sm"
                          v-model="dutyMemoForm.leaderRole"
                        />
                      </div>
                    </div>
                    <div class="form-check form-switch mt-2">
                      <input
                        class="form-check-input"
                        type="checkbox"
                        id="onlyScheduledChk"
                        v-model="dutyMemoForm.onlyScheduled"
                      />
                      <label class="form-check-label small" for="onlyScheduledChk"
                        >แสดงเฉพาะผู้ที่มีเวรในเดือนนี้</label
                      >
                    </div>
                  </div>
                </div>
              </div>

              <!-- Right: A4 Portrait Memo Preview -->
              <div class="col-lg-8 duty-memo-col">
                <div
                  ref="dutyMemoPreview"
                  class="bg-white shadow-sm rounded-3 mx-auto p-4 p-md-5 duty-memo-paper"
                  style="
                    font-family: 'TH Sarabun New', 'Sarabun', sans-serif;
                    font-size: 16pt;
                    color: #000;
                    line-height: 1.15;
                  "
                >
                  <div class="d-flex align-items-center mb-2">
                    <img
                      :src="krutImg"
                      alt="Garuda"
                      style="height: 2cm; width: auto"
                      class="me-3"
                    />
                    <div class="flex-grow-1 text-center" style="margin-right: 1.5cm">
                      <h1
                        class="fw-bold mb-0"
                        style="
                          font-size: 29pt;
                          font-family: 'TH Sarabun New', 'Sarabun', sans-serif;
                        "
                      >
                        บันทึกข้อความ
                      </h1>
                    </div>
                  </div>

                  <div class="d-flex align-items-baseline mb-0">
                    <span
                      class="fw-bold text-nowrap"
                      style="font-size: 20pt; width: 25mm; flex-shrink: 0"
                      >ส่วนราชการ</span
                    >
                    <span style="font-size: 16pt">{{ dutyMemoForm.agency }}</span>
                  </div>
                  <div class="row g-0 align-items-baseline">
                    <div class="col-6 d-flex align-items-baseline">
                      <span
                        class="fw-bold text-nowrap"
                        style="font-size: 18pt; width: 10mm; flex-shrink: 0"
                        >ที่</span
                      >
                      <span style="font-size: 16pt">{{ dutyMemoForm.docNo }}</span>
                    </div>
                    <div class="col-6 d-flex align-items-baseline">
                      <span
                        class="fw-bold text-nowrap"
                        style="font-size: 20pt; width: 15mm; flex-shrink: 0"
                        >วันที่</span
                      >
                      <span style="font-size: 16pt">{{
                        formatThaiMemoDate(dutyMemoForm.docDate)
                      }}</span>
                    </div>
                  </div>
                  <div class="d-flex align-items-baseline mb-0">
                    <span
                      class="fw-bold text-nowrap"
                      style="font-size: 20pt; width: 15mm; flex-shrink: 0"
                      >เรื่อง</span
                    >
                    <span style="font-size: 16pt">{{ dutyMemoForm.subject }}</span>
                  </div>
                  <div class="d-flex align-items-baseline mb-3">
                    <span
                      class="fw-bold text-nowrap"
                      style="font-size: 18pt; width: 15mm; flex-shrink: 0"
                      >เรียน</span
                    >
                    <span style="font-size: 16pt">ผู้อำนวยการโรงพยาบาลชานุมาน</span>
                  </div>

                  <p
                    class="mb-2"
                    style="
                      text-indent: 25mm;
                      text-align: justify;
                      line-height: 1.15;
                      font-size: 16pt;
                    "
                  >
                    {{ dutyMemoForm.reason }}
                  </p>
                  <p
                    class="mb-2"
                    style="
                      text-indent: 25mm;
                      text-align: justify;
                      line-height: 1.15;
                      font-size: 16pt;
                    "
                  >
                    ในการนี้
                    {{ selectedGroup?.department_name }}
                    จึงขออนุมัติให้เจ้าหน้าที่ปฏิบัติงานนอกเวลาราชการ ประจำเดือน{{
                      months[selectedMonth - 1]
                    }}
                    {{ selectedYear + 543 }} ดังรายนามต่อไปนี้
                  </p>

                  <div class="ms-4 mb-2" style="font-size: 16pt; line-height: 1.15">
                    <div
                      v-for="(emp, idx) in memoMembersList"
                      :key="'memo-' + emp.id"
                      class="d-flex"
                    >
                      <span style="width: 24px; flex-shrink: 0">{{ idx + 1 }}.</span>
                      <span style="min-width: 195px; padding-right: 12px; white-space: nowrap">{{
                        emp.person_name
                      }}</span>
                      <span class="text-nowrap">ตำแหน่ง {{ emp.position_name || '-' }}</span>
                    </div>
                    <div v-if="memoMembersList.length === 0" class="text-muted small fst-italic">
                      - ยังไม่มีรายชื่อผู้ขึ้นเวรในเดือนนี้ -
                    </div>
                  </div>

                  <p class="mb-2" style="text-indent: 25mm; font-size: 16pt">
                    จึงเรียนมาเพื่อโปรดทราบและพิจารณาอนุมัติ
                  </p>

                  <div
                    class="ms-auto text-center mt-1 mb-1"
                    style="width: 62%; line-height: 1.15; font-size: 15.5pt"
                  >
                    <div class="pt-3 mb-1 text-nowrap">
                      ({{
                        dutyMemoForm.leaderName ||
                        '....................................................'
                      }})
                    </div>
                    <div v-if="dutyMemoForm.leaderPos" class="text-nowrap">{{ dutyMemoForm.leaderPos }}</div>
                    <div v-if="dutyMemoForm.leaderRole" class="text-nowrap">{{ dutyMemoForm.leaderRole }}</div>
                  </div>

                  <div class="mt-1 mb-1" style="line-height: 1.15; font-size: 15.5pt">
                    <div class="mb-1">เรียน ผู้อำนวยการโรงพยาบาลชานุมาน</div>
                    <div class="ps-5">- ได้ตรวจสอบถูกต้องแล้ว</div>
                    <div class="ps-5 mb-1">- เห็นควรอนุมัติ</div>
                    <div
                      class="text-center mt-1 text-nowrap"
                      style="width: 48%; line-height: 1.15; font-size: 15.5pt"
                    >
                      <div class="pt-3 mb-1">(นายธนากร คนเพียร)</div>
                      <div>นายแพทย์ชำนาญการ รักษาการในตำแหน่ง</div>
                      <div>หัวหน้ากลุ่มงานบริหารทั่วไป</div>
                    </div>
                  </div>

                  <div
                    class="ms-auto text-center mt-1"
                    style="width: 62%; line-height: 1.15; font-size: 15.5pt"
                  >
                    <div class="mb-1">อนุมัติ</div>
                    <div class="pt-3 text-nowrap">(นายธนากร คนเพียร)</div>
                    <div class="text-nowrap">นายแพทย์ชำนาญการ รักษาการในตำแหน่ง</div>
                    <div class="text-nowrap">ผู้อำนวยการโรงพยาบาลชานุมาน</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer border-top px-4 py-3">
            <button
              type="button"
              class="btn btn-light border rounded-pill px-4"
              @click="showDutyMemoModal = false"
            >
              ปิด
            </button>
            <button
              type="button"
              class="btn btn-dark rounded-pill px-4 fw-semibold"
              @click="printDutyMemo"
            >
              <i class="bi bi-printer me-1"></i> สั่งพิมพ์บันทึกข้อความ (A4 แนวตั้ง)
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- OT Reimbursement Summary Modal (สรุป OT เพื่อเบิก) -->
    <div
      v-if="showOtReportModal"
      class="modal fade show d-block ot-report-modal-root"
      tabindex="-1"
      style="background-color: rgba(15, 23, 42, 0.55); z-index: 1065"
    >
      <div class="modal-dialog modal-fullscreen-xl-down modal-xl modal-dialog-centered modal-dialog-scrollable" style="max-width: 96vw">
        <div class="modal-content rounded-4 border-0 shadow-lg">
          <div class="modal-header border-bottom px-4 py-3">
            <h5 class="modal-title fw-bold text-success">
              <i class="bi bi-cash-coin me-2"></i>สรุปหลักฐานการเบิกจ่ายค่าตอบแทนนอกเวลาราชการ (OT)
            </h5>
            <button type="button" class="btn-close" @click="showOtReportModal = false"></button>
          </div>
          <div class="modal-body p-3 p-md-4 bg-light">
            <!-- Controls Bar (Hidden on Print) -->
            <div class="card border-0 shadow-sm rounded-4 mb-3 ot-report-controls">
              <div class="card-body p-3">
                <div class="row g-3 align-items-end">
                  <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">เกณฑ์การนับเวรเบิก OT</label>
                    <select class="form-select form-select-sm" v-model="otForm.countMode" @change="onOtCountModeChange">
                      <option value="holidays">เฉพาะวันหยุด (เสาร์-อาทิตย์ / นักขัตฤกษ์)</option>
                      <option value="all">รวมทุกเวรในตาราง (วันธรรมดา + วันหยุด)</option>
                    </select>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label small fw-bold mb-1">รหัสเวรที่นำมาคิด OT (เลือกได้หลายเวร)</label>
                    <div class="d-flex flex-wrap gap-1">
                      <button
                        v-for="st in otEligibleShifts"
                        :key="'sf-' + st.code"
                        type="button"
                        class="btn btn-sm rounded-pill px-2 py-0"
                        style="font-size: 0.78rem; height: 28px"
                        :class="isShiftSelectedForOt(st.code) ? 'btn-success fw-semibold' : 'btn-outline-secondary bg-white'"
                        :title="st.label ? `${st.code} = ${st.label}` : st.code"
                        @click="toggleOtShiftFilter(st.code)"
                      >
                        {{ st.code }}<span v-if="st.label && st.label !== st.code" class="ms-1 opacity-75">({{ st.label }})</span>
                      </button>
                    </div>
                  </div>
                  <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">ตัวคูณพิเศษ</label>
                    <div class="form-check mt-1">
                      <input class="form-check-input" type="checkbox" id="otDoubleCheck" v-model="otForm.isDouble" />
                      <label class="form-check-label small fw-semibold text-danger" for="otDoubleCheck">
                        คิดอัตรา 2 เท่า
                      </label>
                    </div>
                  </div>
                  <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">หัวหน้าผู้ควบคุม / ตำแหน่ง / สังกัด</label>
                    <div class="d-flex flex-column gap-1">
                      <div class="d-flex gap-1">
                        <input type="text" class="form-control form-control-sm" v-model="otForm.leaderName" @input="saveOtFooterMeta" placeholder="ชื่อหัวหน้า" />
                        <input type="text" class="form-control form-control-sm" v-model="otForm.leaderPos" @input="saveOtFooterMeta" placeholder="ตำแหน่ง" />
                      </div>
                      <input type="text" class="form-control form-control-sm" v-model="otForm.leaderRole" @input="saveOtFooterMeta" placeholder="เช่น หัวหน้ากลุ่มงานบริหารทั่วไป" />
                    </div>
                  </div>
                </div>

                <!-- ผู้จ่ายเงิน & หมายเหตุท้ายกระดาษ -->
                <div class="row g-2 mt-1 pt-2 border-top align-items-start">
                  <div class="col-md-5">
                    <label class="form-label small fw-bold mb-1">ผู้จ่ายเงิน / ตำแหน่งผู้จ่ายเงิน</label>
                    <div class="d-flex gap-1">
                      <input type="text" class="form-control form-control-sm" v-model="otForm.payerName" @input="saveOtFooterMeta" placeholder="ชื่อผู้จ่ายเงิน" />
                      <input type="text" class="form-control form-control-sm" v-model="otForm.payerPos" @input="saveOtFooterMeta" placeholder="ตำแหน่งผู้จ่ายเงิน" />
                    </div>
                  </div>
                  <div class="col-md-7">
                    <label class="form-label small fw-bold mb-1">หมายเหตุท้ายกระดาษ (เว้นว่างได้หากไม่แสดง)</label>
                    <textarea
                      class="form-control form-control-sm"
                      rows="2"
                      v-model="otForm.footerNote"
                      @input="saveOtFooterMeta"
                      placeholder="เช่น ช  ปฏิบัติเวร Refer เวรเช้า 08.00 - 16.00 น."
                    ></textarea>
                  </div>
                </div>

                <!-- รูปแบบตาราง OT (รองรับศูนย์ยานพาหนะ 3 แผ่น) -->
                <div class="mt-2 pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                  <div class="d-flex flex-wrap align-items-center gap-2">
                    <label class="form-label small fw-bold mb-0">
                      <i class="bi bi-layout-text-window me-1 text-primary"></i>
                      รูปแบบตารางเบิกจ่าย:
                    </label>
                    <div class="btn-group btn-group-sm" role="group">
                      <button
                        type="button"
                        class="btn"
                        :class="otForm.layoutMode === 'standard' ? 'btn-dark' : 'btn-outline-secondary bg-white'"
                        @click="setOtLayoutMode('standard')"
                      >
                        แบบปกติ
                      </button>
                      <button
                        type="button"
                        class="btn"
                        :class="otForm.layoutMode === 'shifts3' ? 'btn-dark' : 'btn-outline-secondary bg-white'"
                        @click="setOtLayoutMode('shifts3')"
                      >
                        แยกเวร ช/บ/ด (3 แถว/คน)
                      </button>
                      <button
                        type="button"
                        class="btn"
                        :class="otForm.layoutMode === 'transport5' ? 'btn-dark' : 'btn-outline-secondary bg-white'"
                        @click="setOtLayoutMode('transport5')"
                      >
                        ออกเหตุ / ชม. (510/340/170/100/42.5)
                      </button>
                    </div>
                  </div>
                  <div class="d-flex align-items-center gap-2">
                    <div class="form-check form-check-inline mb-0 ms-2" v-if="otForm.layoutMode === 'shifts3'">
                      <input class="form-check-input" type="checkbox" id="otOnlyActiveCheck" v-model="otForm.onlyActiveInShifts3" />
                      <label class="form-check-label small" for="otOnlyActiveCheck">แสดงเฉพาะผู้มีเวร</label>
                    </div>
                    <div class="form-check form-check-inline mb-0 ms-2" v-if="otForm.layoutMode === 'shifts3'">
                      <input class="form-check-input" type="checkbox" id="otExpandPeriodsCheck" v-model="otForm.expandShiftPeriods" />
                      <label class="form-check-label small fw-semibold text-primary" for="otExpandPeriodsCheck">วันปกติ=บ,ด / วันหยุด=ช,บ,ด</label>
                    </div>
                    <input
                      type="text"
                      class="form-control form-control-sm"
                      style="width: 220px"
                      v-model="otForm.customSubtitle"
                      @input="saveOtSubtitle"
                      placeholder="ข้อความต่อท้ายหัวเรื่อง เช่น (ค่าประกันเวรReferมือ1)"
                    />
                    <button
                      v-if="otForm.layoutMode === 'shifts3' && Object.keys(shifts3Overrides).length > 0"
                      type="button"
                      class="btn btn-sm btn-outline-warning text-dark text-nowrap"
                      @click="resetShifts3Overrides"
                    >
                      <i class="bi bi-arrow-counterclockwise me-1"></i> คืนค่าตามตารางเวร
                    </button>
                    <button
                      v-if="otForm.layoutMode === 'transport5'"
                      type="button"
                      class="btn btn-sm btn-outline-danger text-nowrap"
                      @click="clearTransport5Data"
                    >
                      <i class="bi bi-eraser me-1"></i> ล้างช่องเดือนนี้
                    </button>
                  </div>
                </div>

                <div v-if="otForm.layoutMode === 'shifts3'" class="alert alert-success py-2 px-3 small mt-2 mb-0 rounded-3">
                  <i class="bi bi-hand-index-thumb me-1"></i>
                  <strong>แก้ไขได้โดยตรง:</strong> คลิกที่ช่องวันที่ในตารางด้านล่างเพื่อติ๊กเพิ่ม / ลบ <b>ช, บ, ด</b> ได้ทันที (เช่น ตัดเวรสแตนบายวันที่ออก Refer จริง) — บันทึกอัตโนมัติ
                </div>

                <div v-if="otForm.layoutMode === 'transport5'" class="alert alert-info py-2 px-3 small mt-2 mb-0 rounded-3">
                  <strong>คำแนะนำการกรอกช่องวันที่:</strong>
                  แถว <b>510</b> = Refer อุบลฯ (พิมพ์ <code>R</code>),
                  <b>340</b> = Refer ทั่วไป (พิมพ์ <code>R</code> / <code>RR</code>),
                  <b>170</b> = ครึ่ง OT Refer มุกดาหาร (พิมพ์ <code>R</code>),
                  <b>100</b> = EMS (พิมพ์ <code>E</code> / <code>EE</code>),
                  <b>42.5</b> = ชั่วโมง OT (พิมพ์ตัวเลข ชม. เช่น <code>1</code>, <code>2</code>, <code>5</code>, <code>6</code> เพื่อคูณ 42.5) — บันทึกอัตโนมัติ
                </div>

                <!-- ตั้งค่าอัตราค่าตอบแทน -->
                <div v-if="otForm.layoutMode !== 'transport5'" class="mt-3 pt-2 border-top">
                  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                      <label class="form-label small fw-bold mb-0">
                        <i class="bi bi-cash-stack me-1 text-success"></i>
                        ตั้งค่าอัตราค่าตอบแทน (บาท/เวร)
                      </label>
                      <div class="btn-group btn-group-sm" role="group">
                        <button
                          type="button"
                          class="btn"
                          :class="otForm.rateMode === 'member' ? 'btn-primary' : 'btn-outline-secondary bg-white'"
                          @click="setOtRateMode('member')"
                        >
                          ตามรายบุคคล
                        </button>
                        <button
                          type="button"
                          class="btn"
                          :class="otForm.rateMode === 'shift' ? 'btn-primary' : 'btn-outline-secondary bg-white'"
                          @click="setOtRateMode('shift')"
                        >
                          แยกตามรหัสเวร (คนละราคา)
                        </button>
                        <button
                          type="button"
                          class="btn"
                          :class="otForm.rateMode === 'daytype' ? 'btn-primary' : 'btn-outline-secondary bg-white'"
                          @click="setOtRateMode('daytype')"
                        >
                          วันทำการ / วันหยุด (ฐานข้อมูล)
                        </button>
                      </div>
                    </div>
                    <span class="text-muted" style="font-size: 0.78rem">
                      {{
                        otForm.rateMode === 'shift'
                          ? '* กำหนดราคาต่างกันตามรหัสเวรได้ (เช่น 2 = 240, 2s = 120) และนำมาออกรวมกันได้'
                          : otForm.rateMode === 'daytype'
                            ? '* คำนวณอัตโนมัติตามเรทวันทำการ / วันหยุด / 2 เท่าที่บันทึกไว้ในฐานข้อมูลของพนักงานแต่ละคน'
                            : '* กำหนดแยกเฉพาะแต่ละคนได้ (บันทึกอัตโนมัติ หรือแก้ในช่องตารางด้านล่างได้เช่นกัน)'
                      }}
                    </span>
                  </div>

                  <!-- โหมดแยกวันทำการ / วันหยุด (จากฐานข้อมูล) -->
                  <div v-if="otForm.rateMode === 'daytype'" class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 rounded-3 bg-light border">
                    <div class="small text-secondary">
                      ใช้เรทที่ตั้งไว้ในฐานข้อมูล (เรทวันทำการ / เรทวันหยุด / เรทวันหยุด 2 เท่า) ตามประเภทวันในปฏิทิน
                    </div>
                    <button
                      v-if="canEditSchedule"
                      type="button"
                      class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold bg-white"
                      @click="openMemberRatesModal"
                    >
                      <i class="bi bi-sliders me-1"></i> แก้ไขเรทพนักงาน (ฐานข้อมูล)
                    </button>
                  </div>

                  <!-- โหมดกำหนดอัตราตามรหัสเวร -->
                  <div v-else-if="otForm.rateMode === 'shift'" class="row g-2">
                    <div v-for="st in otEligibleShifts" :key="'ot-shift-rate-' + st.code" class="col-12 col-sm-6 col-lg-3">
                      <div class="d-flex align-items-center justify-content-between gap-2 px-2 py-1 rounded-3 bg-light border">
                        <div class="text-truncate" style="min-width: 0">
                          <div class="small fw-bold text-truncate">เวร {{ st.code }}</div>
                          <div class="text-muted text-truncate" style="font-size: 0.72rem">{{ st.label || '-' }}</div>
                        </div>
                        <div class="input-group input-group-sm flex-shrink-0" style="width: 115px">
                          <input
                            type="number"
                            min="0"
                            step="10"
                            class="form-control text-end fw-semibold"
                            v-model.number="otRatesByShift[st.code]"
                            @input="saveShiftOtRate(st.code)"
                            @change="saveShiftOtRate(st.code)"
                          />
                          <span class="input-group-text">฿</span>
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- โหมดกำหนดอัตรารายบุคคล -->
                  <div v-else class="row g-2">
                    <div v-for="emp in otReportEmployees" :key="'ot-person-rate-' + emp.member.id" class="col-12 col-sm-6 col-lg-4">
                      <div class="d-flex align-items-center justify-content-between gap-2 px-2 py-1 rounded-3 bg-light border">
                        <div class="text-truncate" style="min-width: 0">
                          <div class="small fw-semibold text-truncate">{{ emp.member.person_name }}</div>
                          <div class="text-muted text-truncate" style="font-size: 0.72rem">{{ emp.member.position_name || '-' }}</div>
                        </div>
                        <div class="input-group input-group-sm flex-shrink-0" style="width: 122px">
                          <input
                            type="number"
                            min="0"
                            step="10"
                            class="form-control text-end fw-semibold"
                            v-model.number="otRatesByMember[emp.member.id]"
                            @input="saveMemberOtRate(emp.member.id)"
                            @change="saveMemberOtRate(emp.member.id)"
                          />
                          <span class="input-group-text">฿</span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Printable A4 Landscape Paper -->
            <div class="ot-report-paper bg-white shadow-sm rounded-3 mx-auto p-4">
              <div class="text-center mb-2 ot-paper-header">
                <div class="fw-bold" style="font-size: 15pt; line-height: 1.15">
                  หลักฐานการเบิกจ่ายเงินค่าตอบแทนนอกเวลาราชการ
                  <span v-if="otForm.customSubtitle"> {{ otForm.customSubtitle }}</span>
                  จุดปฏิบัติงาน {{ selectedGroup?.department_name }}<span v-if="!otForm.customSubtitle"> ({{ selectedGroup?.title }})</span>
                  <span v-if="selectedOtShiftLabel && !otForm.customSubtitle"> — {{ selectedOtShiftLabel }}</span>
                  <span v-if="otForm.isDouble">(2 เท่า)</span>
                </div>
                <div style="font-size: 14pt; line-height: 1.15">
                  ชื่อส่วนราชการ โรงพยาบาลชานุมาน จังหวัดอำนาจเจริญ ประจำเดือน {{ months[selectedMonth - 1] }} พ.ศ. {{ selectedYear + 543 }}
                </div>
                <div class="d-flex justify-content-center gap-3" style="font-size: 13.5pt; line-height: 1.15">
                  <span>ใบสำคัญที่............................................./.............................................</span>
                  <span>ลงวันที่.............................................</span>
                </div>
              </div>

              <div class="table-responsive">
                <table class="table table-bordered border-dark table-sm align-middle text-center mb-2 ot-paper-table">
                  <thead>
                    <tr>
                      <th rowspan="2" class="align-middle" style="width: 28px">ลำดับ</th>
                      <th rowspan="2" class="align-middle text-nowrap" style="min-width: 135px">ชื่อ-สกุล</th>
                      <th rowspan="2" class="align-middle text-nowrap" style="min-width: 105px">ตำแหน่ง</th>
                      <th v-if="otForm.layoutMode === 'shifts3'" rowspan="2" class="align-middle" style="width: 28px">เวร</th>
                      <th rowspan="2" class="align-middle" style="width: 52px; line-height: 1.05">อัตรา<br />ค่าตอบแทน</th>
                      <th :colspan="daysInMonth.length" class="text-center">เดือน {{ months[selectedMonth - 1] }} พ.ศ.{{ selectedYear + 543 }}</th>
                      <th rowspan="2" class="align-middle" style="width: 32px; line-height: 1.05">รวม</th>
                      <th rowspan="2" class="align-middle" style="width: 54px; line-height: 1.05">จำนวน<br />เงิน</th>
                      <th rowspan="2" class="align-middle" style="width: 54px">รวม</th>
                      <th rowspan="2" class="align-middle text-nowrap" style="width: 42px">ว/ด/ป</th>
                      <th rowspan="2" class="align-middle text-nowrap" style="width: 66px; line-height: 1.05">ลายมือชื่อ<br />ผู้รับเงิน</th>
                      <th rowspan="2" class="align-middle text-nowrap" style="width: 48px">หมายเหตุ</th>
                    </tr>
                    <tr>
                      <th
                        v-for="d in daysInMonth"
                        :key="'oth-' + d"
                        style="width: 20px; padding: 1px 0"
                        :class="{ 'ot-holiday-col': isHolidayOrWeekend(d) }"
                      >
                        {{ d }}
                      </th>
                    </tr>
                  </thead>
                  <tbody>
                    <template v-for="(emp, idx) in otReportEmployees" :key="'otemp-' + emp.member.id">
                      <tr v-for="(row, bIdx) in emp.breakdowns" :key="'otr-' + row.rowKey">
                        <td v-if="bIdx === 0" :rowspan="emp.breakdowns.length">{{ idx + 1 }}</td>
                        <td v-if="bIdx === 0" :rowspan="emp.breakdowns.length" class="text-start px-2 text-nowrap">{{ emp.member.person_name }}</td>
                        <td v-if="bIdx === 0" :rowspan="emp.breakdowns.length" class="text-start px-2 text-nowrap">{{ emp.member.position_name || '-' }}</td>
                        <td v-if="otForm.layoutMode === 'shifts3'" class="fw-semibold">{{ row.periodLabel }}</td>
                        <td class="text-end px-1">
                          <template v-if="otForm.rateMode === 'member' && otForm.layoutMode === 'standard'">
                            <input
                              type="number"
                              min="0"
                              step="10"
                              class="form-control form-control-sm text-end p-0 px-1 border border-primary-subtle bg-white ot-rate-input"
                              v-model.number="otRatesByMember[row.member.id]"
                              @input="saveMemberOtRate(row.member.id)"
                              @change="saveMemberOtRate(row.member.id)"
                            />
                            <span class="ot-rate-print">{{ row.rateDisplay }}</span>
                          </template>
                          <span v-else class="text-nowrap">{{ row.rateDisplay }}</span>
                        </td>
                        <td
                          v-for="d in daysInMonth"
                          :key="'otc-' + row.rowKey + '-' + d"
                          style="padding: 0"
                          :class="{
                            'ot-holiday-col': isHolidayOrWeekend(d),
                            'ot-shifts3-cell': otForm.layoutMode === 'shifts3'
                          }"
                          :title="otForm.layoutMode === 'shifts3' ? `คลิกเพื่อสลับเวร ${row.periodLabel} วันที่ ${d}` : ''"
                          @click="otForm.layoutMode === 'shifts3' && toggleShifts3Cell(row, d)"
                        >
                          <input
                            v-if="otForm.layoutMode === 'transport5'"
                            type="text"
                            maxlength="4"
                            class="ot-cell-input text-center fw-semibold"
                            :value="transport5Data[`${row.member.id}_${row.effectiveRate}_${d}`] || ''"
                            @input="updateTransport5Cell(row.member.id, row.effectiveRate, d, $event.target.value)"
                          />
                          <template v-else>{{ row.marks[d] || '' }}</template>
                        </td>
                        <td class="fw-bold">{{ otForm.layoutMode === 'transport5' && row.daysCount === 0 ? '' : row.daysCount }}</td>
                        <td class="text-end px-1 fw-bold">{{ otForm.layoutMode === 'transport5' && row.totalAmount === 0 ? '' : row.totalAmount.toLocaleString() }}</td>
                        <td v-if="bIdx === 0" :rowspan="emp.breakdowns.length" class="text-end px-1 fw-bold">
                          {{ emp.totalAmount.toLocaleString() }}
                        </td>
                        <td v-if="bIdx === 0" :rowspan="emp.breakdowns.length"></td>
                        <td v-if="bIdx === 0" :rowspan="emp.breakdowns.length"></td>
                        <td v-if="bIdx === 0" :rowspan="emp.breakdowns.length"></td>
                      </tr>
                    </template>
                    <tr class="fw-bold">
                      <td :colspan="otForm.layoutMode === 'shifts3' ? 5 : 4" class="text-center">รวม</td>
                      <td :colspan="daysInMonth.length"></td>
                      <td>{{ otForm.layoutMode === 'standard' ? otTotalDaysAll : '' }}</td>
                      <td class="text-end px-1">{{ otForm.layoutMode === 'standard' ? otTotalAmountAll.toLocaleString() : '' }}</td>
                      <td class="text-end px-1">{{ otTotalAmountAll.toLocaleString() }}</td>
                      <td colspan="3"></td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <div class="ot-paper-footer">
                <div class="row g-0 align-items-start mt-1" style="font-size: 13pt; line-height: 1.2">
                  <div class="col-7 ps-3">
                    <div class="d-flex">
                      <div style="width: 155px">จำนวนเงิน &nbsp;&nbsp;(ตัวอักษร)</div>
                      <div class="fw-bold">({{ thaiBahtText(otTotalAmountAll) }})</div>
                    </div>
                    <div class="mt-1">
                      ขอรับรองว่าผู้ที่ได้รับเงินค่าตอบแทนการปฏิบัติงานนอกเวลาดังกล่าวได้ปฏิบัติงานนอกเวลาจริง
                    </div>
                  </div>
                  <div class="col-5 ps-3">
                    <div class="text-nowrap">ลงชื่อ....................................ผู้จ่ายเงิน................/................/................</div>
                    <div v-if="otForm.payerName" class="ps-4">({{ otForm.payerName }})</div>
                    <div v-if="otForm.payerPos" class="ps-3">{{ otForm.payerPos }}</div>
                  </div>
                </div>

                <div class="row mt-2 pt-1" style="font-size: 13pt; line-height: 1.2">
                  <div class="col-6 text-center">
                    <div>(ลงชื่อ)....................................หัวหน้าผู้ควบคุม</div>
                    <div>({{ otForm.leaderName || '....................................................' }})</div>
                    <div v-if="otForm.leaderPos">{{ otForm.leaderPos }}</div>
                    <div v-if="otForm.leaderRole">{{ otForm.leaderRole }}</div>
                  </div>
                  <div class="col-6 text-center">
                    <div>(ลงชื่อ)....................................ผู้อนุมัติจ่ายเงิน</div>
                    <div>(นายธนากร คนเพียร)</div>
                    <div>นายแพทย์ชำนาญการ รักษาการในตำแหน่ง</div>
                    <div>ผู้อำนวยการโรงพยาบาลชานุมาน</div>
                  </div>
                </div>

                <div v-if="otForm.footerNote && otForm.footerNote.trim()" class="d-flex align-items-start ps-5 mt-2" style="font-size: 12pt; line-height: 1.18">
                  <div class="fw-semibold me-4 text-nowrap">หมายเหตุ :</div>
                  <div style="white-space: pre-line">{{ otForm.footerNote }}</div>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer border-top px-4 py-3">
            <button type="button" class="btn btn-light border rounded-pill px-4" @click="showOtReportModal = false">ปิด</button>
            <button type="button" class="btn btn-success rounded-pill px-4 fw-semibold" @click="printOtReport">
              <i class="bi bi-printer me-1"></i> สั่งพิมพ์หลักฐานเบิกจ่าย (A4 แนวนอน)
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Manage Member OT Rates (Database) -->
    <div v-if="showMemberRatesModal" class="modal fade show d-block modal-backdrop-custom">
      <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header bg-info text-white border-0 px-4 py-3">
            <h5 class="modal-title fw-bold">
              <i class="bi bi-sliders me-2"></i>จัดการเรท OT พนักงาน ({{ selectedGroup?.title }})
            </h5>
            <button type="button" class="btn-close btn-close-white" @click="showMemberRatesModal = false"></button>
          </div>
          <div class="modal-body p-4">
            <div class="p-3 rounded-3 bg-light border mb-3">
              <div class="small fw-bold text-secondary mb-2">
                <i class="bi bi-lightning-charge-fill text-warning me-1"></i>กำหนดเรทเริ่มต้นทั้งกลุ่ม (กรอกแล้วกดนำไปใช้กับทุกคน)
              </div>
              <div class="row g-2 align-items-end">
                <div class="col-6 col-md-3">
                  <label class="form-label small mb-1">เรทวันทำการ (฿)</label>
                  <input type="number" min="0" step="10" class="form-control form-control-sm" v-model.number="memberRateBulk.workday" placeholder="เช่น 345" />
                </div>
                <div class="col-6 col-md-3">
                  <label class="form-label small mb-1">เรทวันหยุด (฿)</label>
                  <input type="number" min="0" step="10" class="form-control form-control-sm" v-model.number="memberRateBulk.holiday" placeholder="เช่น 690" />
                </div>
                <div class="col-6 col-md-3">
                  <label class="form-label small mb-1">เรทวันหยุด 2 เท่า (฿)</label>
                  <input type="number" min="0" step="10" class="form-control form-control-sm" v-model.number="memberRateBulk.special" placeholder="เช่น 1380" />
                </div>
                <div class="col-6 col-md-3">
                  <button type="button" class="btn btn-sm btn-outline-primary w-100 fw-semibold" @click="applyBulkMemberRates">
                    <i class="bi bi-check2-all me-1"></i> ตั้งค่าให้ทุกคน
                  </button>
                </div>
              </div>
            </div>

            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th width="50" class="text-center">#</th>
                    <th>ชื่อ - สกุล</th>
                    <th>ตำแหน่ง</th>
                    <th width="160" class="text-center">เรทวันทำการ (฿)</th>
                    <th width="160" class="text-center">เรทวันหยุด (฿)</th>
                    <th width="170" class="text-center">เรทวันหยุด 2 เท่า (฿)</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(mr, idx) in memberRateRows" :key="'mr-' + mr.member_id">
                    <td class="text-center text-muted">{{ idx + 1 }}</td>
                    <td class="fw-semibold text-dark">{{ mr.person_name }}</td>
                    <td class="small text-muted">{{ mr.position_name || '-' }}</td>
                    <td>
                      <input type="number" min="0" step="10" class="form-control form-control-sm text-end" v-model.number="mr.ot_rate_workday" placeholder="-" />
                    </td>
                    <td>
                      <input type="number" min="0" step="10" class="form-control form-control-sm text-end" v-model.number="mr.ot_rate_holiday" placeholder="-" />
                    </td>
                    <td>
                      <input type="number" min="0" step="10" class="form-control form-control-sm text-end" v-model.number="mr.ot_rate_special" placeholder="อัตโนมัติ (x2)" />
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
          <div class="modal-footer border-top px-4 py-3">
            <button type="button" class="btn btn-light border rounded-pill px-4" @click="showMemberRatesModal = false">
              ปิด
            </button>
            <button type="button" class="btn btn-success rounded-pill px-4 fw-semibold" @click="saveAllMemberOtRates" :disabled="savingMemberRates">
              <span v-if="savingMemberRates" class="spinner-border spinner-border-sm me-1"></span>
              <i v-else class="bi bi-save me-1"></i> บันทึกเรทลงฐานข้อมูล
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal: Evidence Documents (ตารางเวรขอขึ้น / ตารางเวรปฏิบัติงาน / รายงานผลปฏิบัติงาน) -->
    <div v-if="showEvidenceModal" class="modal fade show d-block modal-backdrop-custom ot-report-modal-root">
      <div class="modal-dialog modal-fullscreen modal-dialog-scrollable">
        <div class="modal-content border-0">
          <div class="modal-header bg-white border-bottom px-4 py-3 d-print-none">
            <div class="d-flex flex-wrap align-items-center gap-3">
              <h5 class="modal-title fw-bold text-primary mb-0">
                <i class="bi bi-file-earmark-medical me-2"></i>
                {{
                  evidenceForm.type === 'request'
                    ? 'ตารางเวรขอขึ้นปฏิบัติงานนอกเวลาราชการ'
                    : evidenceForm.type === 'actual'
                      ? 'ตารางเวรปฏิบัติงานนอกเวลาราชการ'
                      : 'แบบรายงานผลการปฏิบัติงานนอกเวลา (รายบุคคล)'
                }}
              </h5>
              <div class="btn-group btn-group-sm" role="group">
                <button
                  type="button"
                  class="btn fw-semibold"
                  :class="evidenceForm.type === 'request' ? 'btn-primary' : 'btn-outline-primary'"
                  @click="evidenceForm.type = 'request'"
                >
                  ตารางเวรขอขึ้น
                </button>
                <button
                  type="button"
                  class="btn fw-semibold"
                  :class="evidenceForm.type === 'actual' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark'"
                  @click="evidenceForm.type = 'actual'"
                >
                  ตารางเวรปฏิบัติงาน
                </button>
                <button
                  type="button"
                  class="btn fw-semibold"
                  :class="evidenceForm.type === 'performance' ? 'btn-secondary' : 'btn-outline-secondary'"
                  @click="evidenceForm.type = 'performance'"
                >
                  รายงานผลปฏิบัติงาน
                </button>
              </div>
            </div>
            <button type="button" class="btn-close" @click="showEvidenceModal = false"></button>
          </div>
          <div class="modal-body p-3 p-md-4 bg-light">
            <!-- Controls -->
            <div class="card border-0 shadow-sm rounded-4 mb-3 ot-report-controls d-print-none">
              <div class="card-body p-3">
                <div class="row g-2 align-items-end">
                  <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">เกณฑ์การนับเวร</label>
                    <select class="form-select form-select-sm" v-model="evidenceForm.countMode">
                      <option value="holidays">เฉพาะวันหยุด (เสาร์-อาทิตย์ / นักขัตฤกษ์)</option>
                      <option value="all">รวมทุกเวรในตาราง (วันธรรมดา + วันหยุด)</option>
                    </select>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label small fw-bold mb-1">รหัสเวรที่ออกเอกสาร</label>
                    <div class="d-flex flex-wrap gap-1">
                      <button
                        type="button"
                        class="btn btn-sm rounded-pill px-2 py-0"
                        style="font-size: 0.78rem; height: 28px"
                        :class="evidenceForm.shiftFilters.length === 0 ? 'btn-primary fw-semibold' : 'btn-outline-secondary bg-white'"
                        @click="evidenceForm.shiftFilters = []"
                      >
                        ทั้งหมด
                      </button>
                      <button
                        v-for="st in otEligibleShifts"
                        :key="'evf-' + st.code"
                        type="button"
                        class="btn btn-sm rounded-pill px-2 py-0"
                        style="font-size: 0.78rem; height: 28px"
                        :class="evidenceForm.shiftFilters.includes(st.code) ? 'btn-primary fw-semibold' : 'btn-outline-secondary bg-white'"
                        @click="toggleEvidenceShift(st.code)"
                      >
                        {{ st.code }}
                      </button>
                    </div>
                  </div>
                  <div v-if="evidenceForm.type === 'performance'" class="col-md-3">
                    <label class="form-label small fw-bold mb-1">เลือกเจ้าหน้าที่</label>
                    <select class="form-select form-select-sm" v-model="evidenceForm.memberId">
                      <option value="">พิมพ์ทุกคน ({{ evidenceRows.length }} คน)</option>
                      <option v-for="r in evidenceRows" :key="'evm-' + r.member.id" :value="r.member.id">
                        {{ r.member.person_name }}
                      </option>
                    </select>
                  </div>
                  <div v-else class="col-md-3">
                    <label class="form-label small fw-bold mb-1">หัวหน้าผู้ควบคุม / ตำแหน่ง</label>
                    <div class="d-flex flex-column gap-1">
                      <div class="d-flex gap-1">
                        <input type="text" class="form-control form-control-sm" v-model="evidenceForm.leaderName" placeholder="ชื่อหัวหน้า" />
                        <input type="text" class="form-control form-control-sm" v-model="evidenceForm.leaderPos" placeholder="ตำแหน่ง" />
                      </div>
                      <input type="text" class="form-control form-control-sm" v-model="evidenceForm.leaderRole" placeholder="เช่น หัวหน้ากลุ่มงานบริหารทั่วไป" />
                    </div>
                  </div>
                  <div class="col-md-2">
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" id="evDoubleCheck" v-model="evidenceForm.isDouble" />
                      <label class="form-check-label small fw-semibold text-danger" for="evDoubleCheck">
                        (2 เท่า)
                      </label>
                    </div>
                  </div>
                </div>
                <div v-if="evidenceForm.type === 'performance'" class="mt-2 pt-2 border-top">
                  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                      <label class="form-label small fw-bold mb-0">รูปแบบเวลาปฏิบัติ:</label>
                      <div class="btn-group btn-group-sm" role="group">
                        <button
                          type="button"
                          class="btn"
                          :class="evidenceForm.timeMode === 'single' ? 'btn-dark' : 'btn-outline-secondary bg-white'"
                          @click="setEvidenceTimeMode('single')"
                        >
                          แบบปกติ (1 ช่วงเวลา/วัน)
                        </button>
                        <button
                          type="button"
                          class="btn"
                          :class="evidenceForm.timeMode === 'shifts3' ? 'btn-dark' : 'btn-outline-secondary bg-white'"
                          @click="setEvidenceTimeMode('shifts3')"
                        >
                          แยกเวร เช้า / บ่าย / ดึก
                        </button>
                      </div>
                      <div v-if="evidenceForm.timeMode === 'shifts3'" class="btn-group btn-group-sm ms-1" role="group">
                        <button
                          type="button"
                          class="btn"
                          :class="evidenceForm.splitShiftLines ? 'btn-primary' : 'btn-outline-secondary bg-white'"
                          @click="evidenceForm.splitShiftLines = true"
                        >
                          แยกคนละแถว (ช / บ / ด)
                        </button>
                        <button
                          type="button"
                          class="btn"
                          :class="!evidenceForm.splitShiftLines ? 'btn-primary' : 'btn-outline-secondary bg-white'"
                          @click="evidenceForm.splitShiftLines = false"
                        >
                          รวมในแถวเดียวของวันนั้น
                        </button>
                      </div>
                    </div>
                  </div>

                  <div v-if="evidenceForm.timeMode === 'single'" class="row g-2">
                    <div class="col-md-3">
                      <label class="form-label small fw-bold mb-1">เวลาปฏิบัติ (วันธรรมดา)</label>
                      <input type="text" class="form-control form-control-sm" v-model="evidenceForm.workdayTime" />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label small fw-bold mb-1">เวลาปฏิบัติ (วันหยุด)</label>
                      <input type="text" class="form-control form-control-sm" v-model="evidenceForm.holidayTime" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label small fw-bold mb-1">ข้อความผลการปฏิบัติงาน</label>
                      <input type="text" class="form-control form-control-sm" v-model="evidenceForm.workResultText" />
                    </div>
                  </div>

                  <div v-else class="row g-2">
                    <div class="col-md-2">
                      <label class="form-label small fw-bold mb-1">เวลาเวรเช้า (ช)</label>
                      <input type="text" class="form-control form-control-sm" v-model="evidenceForm.morningTime" />
                    </div>
                    <div class="col-md-2">
                      <label class="form-label small fw-bold mb-1">เวลาเวรบ่าย (บ)</label>
                      <input type="text" class="form-control form-control-sm" v-model="evidenceForm.afternoonTime" />
                    </div>
                    <div class="col-md-2">
                      <label class="form-label small fw-bold mb-1">เวลาเวรดึก (ด)</label>
                      <input type="text" class="form-control form-control-sm" v-model="evidenceForm.nightTime" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label small fw-bold mb-1">ข้อความผลการปฏิบัติงาน</label>
                      <input type="text" class="form-control form-control-sm" v-model="evidenceForm.workResultText" />
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Form 1 & Form 3: Landscape Schedule Forms -->
            <div v-if="evidenceForm.type === 'request' || evidenceForm.type === 'actual'" class="ot-report-paper bg-white shadow-sm rounded-3 mx-auto p-4">
              <div class="text-center mb-2">
                <div class="fw-bold" style="font-size: 16pt">
                  {{ evidenceForm.type === 'request' ? 'ตารางการเวรขอขึ้นปฏิบัติงานนอกเวลาราชการ' : 'ตารางการเวรปฏิบัติงานนอกเวลาราชการ' }}
                  {{ selectedGroup?.department_name }} ({{ selectedGroup?.title }}) โรงพยาบาลชานุมาน
                  <span v-if="evidenceShiftLabel"> — {{ evidenceShiftLabel }}</span>
                  <span v-if="evidenceForm.isDouble">(2 เท่า)</span>
                </div>
                <div style="font-size: 15pt">
                  ประจำเดือน {{ months[selectedMonth - 1] }} {{ selectedYear + 543 }}
                </div>
              </div>

              <div class="table-responsive">
                <table class="table table-bordered border-dark table-sm align-middle text-center mb-2 ot-paper-table">
                  <thead>
                    <tr>
                      <th rowspan="2" class="align-middle" style="width: 28px">ลำดับ</th>
                      <th rowspan="2" class="align-middle text-nowrap" style="min-width: 135px">ชื่อ-สกุล</th>
                      <th rowspan="2" class="align-middle text-nowrap" style="min-width: 110px">ตำแหน่ง</th>
                      <th :colspan="daysInMonth.length" class="text-center">วันที่ปฏิบัติงานล่วงเวลา</th>
                      <th rowspan="2" class="align-middle" style="width: 34px; line-height: 1.05">รวม<br />วัน</th>
                      <th rowspan="2" class="align-middle" style="width: 44px">หยุด</th>
                      <th rowspan="2" class="align-middle" style="width: 60px">หมายเหตุ</th>
                    </tr>
                    <tr>
                      <th
                        v-for="d in daysInMonth"
                        :key="'evh-' + d"
                        style="width: 20px; padding: 1px 0"
                        :class="{ 'ot-holiday-col': isHolidayOrWeekend(d) }"
                      >
                        {{ d }}
                      </th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(row, idx) in evidenceRows" :key="'evr-' + row.member.id">
                      <td>{{ idx + 1 }}</td>
                      <td class="text-start px-2 text-nowrap">{{ row.member.person_name }}</td>
                      <td class="text-start px-2 text-nowrap">{{ row.member.position_name || '-' }}</td>
                      <td
                        v-for="d in daysInMonth"
                        :key="'evc-' + row.member.id + '-' + d"
                        style="padding: 0"
                        :class="{ 'ot-holiday-col': isHolidayOrWeekend(d) }"
                      >
                        {{ evidenceForm.type === 'request' ? (row.requestMarks[d] || '') : (row.actualMarks[d] || '') }}
                      </td>
                      <td class="fw-bold">{{ row.daysCount }}</td>
                      <td></td>
                      <td></td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <div class="row mt-3 pt-1" style="font-size: 14.5pt; line-height: 1.2">
                <div class="col-6 text-center">
                  <div class="mb-1">(ลงชื่อ)........................................................................หัวหน้าผู้ควบคุม</div>
                  <div>({{ evidenceForm.leaderName || '....................................................' }})</div>
                  <div v-if="evidenceForm.leaderPos">{{ evidenceForm.leaderPos }}</div>
                  <div v-if="evidenceForm.leaderRole">{{ evidenceForm.leaderRole }}</div>
                </div>
                <div class="col-6 text-center">
                  <div class="mb-1">(ลงชื่อ)........................................................................ผู้อนุมัติจ่ายเงิน</div>
                  <div>(นายธนากร คนเพียร)</div>
                  <div>นายแพทย์ชำนาญการ รักษาการในตำแหน่ง</div>
                  <div>ผู้อำนวยการโรงพยาบาลชานุมาน</div>
                </div>
              </div>
              <div class="mt-2 ms-4" style="font-size: 14pt">
                <strong>หมายเหตุ :</strong>
                <span v-if="evidenceForm.type === 'request'" class="ms-3">X = ปฏิบัติงานนอกเวลาราชการ วันหยุดราชการ วันหยุดนักขัตฤกษ์</span>
                <span v-else class="ms-3">O = วันหยุดราชการ / เสาร์-อาทิตย์, รหัสเวร = วันธรรมดา</span>
              </div>
            </div>

            <!-- Form 5: Portrait Performance Report Per Employee -->
            <div v-else>
              <div
                v-for="(row, idx) in performancePrintRows"
                :key="'perf-' + row.member.id"
                class="ot-report-paper bg-white shadow-sm rounded-3 mx-auto p-4 mb-4"
                :class="{ 'page-break-after-sheet': idx < performancePrintRows.length - 1 }"
                style="max-width: 210mm"
              >
                <div class="text-center mb-3">
                  <div class="fw-bold" style="font-size: 16pt">แบบรายงานผลการปฏิบัติงานนอกเวลา</div>
                  <div style="font-size: 15pt">ประจำเดือน {{ months[selectedMonth - 1] }} {{ selectedYear + 543 }}</div>
                </div>
                <div class="mb-3" style="font-size: 14.5pt">
                  <div class="row">
                    <div class="col-6">ชื่อ-นามสกุล {{ row.member.person_name }}</div>
                    <div class="col-6">ตำแหน่ง {{ row.member.position_name || '-' }}</div>
                  </div>
                  <div>จุดปฏิบัติงาน {{ selectedGroup?.department_name }} ({{ selectedGroup?.title }})</div>
                </div>
                <table
                  class="table table-bordered border-dark table-sm align-middle text-center mb-0"
                  :style="{ fontSize: row.perfEntries.length > 12 ? '12pt' : '13.5pt' }"
                >
                  <thead>
                    <tr>
                      <th style="width: 15%">วันที่ปฏิบัติ</th>
                      <th style="width: 19%">เวลาปฏิบัติ</th>
                      <th>ผลการปฏิบัติงาน</th>
                      <th style="width: 17%">ลายมือชื่อผู้ปฏิบัติ</th>
                      <th style="width: 17%">ลายมือชื่อผู้รับรอง</th>
                      <th style="width: 9%">หมายเหตุ</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="pe in row.perfEntries"
                      :key="'pdt-' + row.member.id + '-' + pe.key"
                      :style="{ height: row.perfEntries.length > 12 ? '24px' : '32px' }"
                    >
                      <td class="text-nowrap">{{ pe.day }} {{ months[selectedMonth - 1] }} {{ selectedYear + 543 }}</td>
                      <td style="white-space: pre-line">{{ pe.timeText }}</td>
                      <td class="text-start ps-2">{{ pe.resultText }}</td>
                      <td></td>
                      <td></td>
                      <td></td>
                    </tr>
                    <tr
                      v-for="blank in row.blankCount"
                      :key="'pbl-' + blank"
                      :style="{ height: row.perfEntries.length > 12 ? '24px' : '32px' }"
                    >
                      <td>&nbsp;</td>
                      <td></td>
                      <td></td>
                      <td></td>
                      <td></td>
                      <td></td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          <div class="modal-footer bg-white border-top px-4 py-3 d-print-none">
            <button type="button" class="btn btn-light border rounded-pill px-4" @click="showEvidenceModal = false">ปิด</button>
            <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold" @click="printEvidenceDoc">
              <i class="bi bi-printer me-1"></i> สั่งพิมพ์เอกสาร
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
import krutImg from '../../assets/krut.png';

export default {
  name: 'DepartmentSchedule',
  data() {
    const now = new Date();
    const curY = now.getFullYear();
    return {
      loading: false,
      saving: false,
      multiShiftMode: false,
      viewMode: 'schedule',
      groups: [],
      selectedGroupId: '',
      members: [],
      departments: [],
      allStaff: [],
      mophChannels: [],
      sendingNotify: false,
      weekdayOptions: [
        { val: 1, label: 'จ' },
        { val: 2, label: 'อ' },
        { val: 3, label: 'พ' },
        { val: 4, label: 'พฤ' },
        { val: 5, label: 'ศ' },
        { val: 6, label: 'ส' },
        { val: 7, label: 'อา' }
      ],
      selectedMonth: now.getMonth() + 1,
      selectedYear: curY,
      yearOptions: [curY - 1, curY, curY + 1],
      months: [
        'มกราคม',
        'กุมภาพันธ์',
        'มีนาคม',
        'เมษายน',
        'พฤษภาคม',
        'มิถุนายน',
        'กรกฎาคม',
        'สิงหาคม',
        'กันยายน',
        'ตุลาคม',
        'พฤศจิกายน',
        'ธันวาคม'
      ],
      activeBrush: 'ช',
      monthHolidays: {},
      isLocked: false,
      lockInfo: null,
      togglingLock: false,
      showPrintModal: false,
      printNote: '',
      printLeaderForm: {
        groupId: null,
        name: '',
        pos: '',
        role: ''
      },
      showGroupModal: false,
      groupForm: {
        id: 0,
        department_id: '',
        department_name: '',
        title: '',
        notify_channel: '',
        notify_enabled: false,
        notify_days: [1, 2, 3, 4, 5, 6, 7],
        notify_time: '08:00',
        notify_shift_codes: [],
        scheduler_name: '',
        scheduler_position: '',
        shift_types: []
      },
      showMemberModal: false,
      staffSearch: '',
      showAllStaff: false,
      selectedStaffToAdd: [],
      manualMemberName: '',
      manualMemberPhone: '',
      currentUserId: localStorage.getItem('user_id') || '',
      currentUserDeptId: '',
      isSystemAdmin: false,
      showPermissionModal: false,
      groupUsers: [],
      permUserSearch: '',
      showAllPermStaff: false,
      krutImg,
      showDutyMemoModal: false,
      showOtReportModal: false,
      showEvidenceModal: false,
      evidenceForm: {
        type: 'request',
        countMode: 'holidays',
        shiftFilters: [],
        isDouble: false,
        leaderName: '',
        leaderPos: '',
        leaderRole: '',
        memberId: '',
        timeMode: 'single',
        splitShiftLines: true,
        workdayTime: '16.00 - 20.00 น.',
        holidayTime: '08.00 - 16.00 น.',
        morningTime: '08.00 - 16.00 น.',
        afternoonTime: '16.00 - 24.00 น.',
        nightTime: '24.00 - 08.00 น.',
        workResultText: '-ปฏิบัติงานนอกเวลาราชการตามที่ได้รับมอบหมาย'
      },
      showMemberRatesModal: false,
      savingMemberRates: false,
      memberRateRows: [],
      memberRateBulk: { workday: '', holiday: '', special: '' },
      otRatesByMember: {},
      otRatesByShift: {},
      transport5Data: {},
      shifts3Overrides: {},
      otForm: {
        layoutMode: 'standard',
        customSubtitle: '',
        onlyActiveInShifts3: true,
        expandShiftPeriods: true,
        countMode: 'holidays',
        shiftFilters: [],
        rateMode: 'member',
        defaultRate: 240,
        isDouble: false,
        leaderName: '',
        leaderPos: '',
        leaderRole: '',
        payerName: 'นายปาราเมศ  แย้มงาม',
        payerPos: 'เจ้าพนักงานธุรการชำนาญงาน',
        footerNote: ''
      },
      dutyMemoForm: {
        agency: '',
        docNo: 'อจ.0033/',
        docDate: '',
        subject: '',
        reason: '',
        leaderName: '',
        leaderPos: '',
        leaderRole: '',
        onlyScheduled: true
      },
      permForm: {
        target_user_id: '',
        access_level: 'STAFF'
      }
    };
  },
  computed: {
    selectedGroup() {
      return this.groups.find((g) => String(g.id) === String(this.selectedGroupId)) || null;
    },
    selectedGroupAccess() {
      if (this.isSystemAdmin) return 'ADMIN';
      return this.selectedGroup?.access_level || null;
    },
    canManageGroup() {
      return this.isSystemAdmin || this.selectedGroupAccess === 'ADMIN';
    },
    canEditSchedule() {
      return this.isSystemAdmin || ['ADMIN', 'STAFF'].includes(this.selectedGroupAccess);
    },
    memoMembersList() {
      if (!this.dutyMemoForm.onlyScheduled) return this.members;
      return this.members.filter((m) => this.countMemberShifts(m) > 0);
    },
    otEligibleShifts() {
      return (this.selectedGroup?.shift_types || [])
        .map((st) => ({
          code: String(st.code || '').trim(),
          label: String(st.label || st.code || '').trim(),
          eligible: st.is_ot !== undefined ? Boolean(st.is_ot) : String(st.code || '').trim() !== 'X',
          ot_group: String(st.ot_group || '').trim(),
          ot_rate: st.ot_rate !== undefined && st.ot_rate !== '' && st.ot_rate !== null ? Number(st.ot_rate) : null
        }))
        .filter((st) => st.code !== '' && st.eligible);
    },
    otButtonGroups() {
      const shifts = this.otEligibleShifts;
      const n = shifts.length;
      if (n === 0) return [];
      const parent = Array.from({ length: n }, (_, i) => i);
      const find = (x) => (parent[x] === x ? x : (parent[x] = find(parent[x])));
      const union = (a, b) => {
        const ra = find(a);
        const rb = find(b);
        if (ra !== rb) parent[rb] = ra;
      };
      for (let i = 0; i < n; i++) {
        const gi = shifts[i].ot_group;
        if (!gi) continue;
        for (let j = 0; j < n; j++) {
          if (i === j) continue;
          if (shifts[j].ot_group === gi || shifts[j].code === gi) {
            union(i, j);
          }
        }
      }
      const buckets = new Map();
      for (let i = 0; i < n; i++) {
        const root = find(i);
        const st = shifts[i];
        const desc = st.label ? `${st.code} = ${st.label}` : st.code;
        if (!buckets.has(root)) {
          buckets.set(root, {
            key: `grp-${root}-${st.code}`,
            codes: [st.code],
            labels: [desc],
            label: st.code,
            title: desc
          });
        } else {
          const grp = buckets.get(root);
          grp.codes.push(st.code);
          grp.labels.push(desc);
          grp.label = grp.codes.join(' + ');
          grp.title = grp.labels.join(', ');
        }
      }
      return Array.from(buckets.values());
    },
    selectedOtShiftLabel() {
      const filters = Array.isArray(this.otForm.shiftFilters) ? this.otForm.shiftFilters : [];
      if (filters.length === 0) return '';
      if (filters.length === 1) {
        const code = filters[0];
        const found = this.otEligibleShifts.find((s) => s.code === code);
        return found && found.label !== found.code ? `เวร ${found.code} (${found.label})` : `เวร ${code}`;
      }
      return `เวร ${filters.join(', ')}`;
    },
    otReportRows() {
      const layoutMode = this.otForm.layoutMode || 'standard';
      if (layoutMode === 'transport5') {
        const rates = [510, 340, 170, 100, 42.5];
        const resultRows = [];
        for (const m of this.members) {
          for (const rate of rates) {
            const marks = {};
            let daysCount = 0;
            for (const d of this.daysInMonth) {
              const raw = String(this.transport5Data[`${m.id}_${rate}_${d}`] || '').trim();
              if (!raw) continue;
              marks[d] = raw;
              if (rate === 42.5) {
                daysCount += parseFloat(raw) || 0;
              } else if (/^\d+(\.\d+)?$/.test(raw)) {
                daysCount += parseFloat(raw) || 0;
              } else {
                daysCount += raw.replace(/\s+/g, '').length;
              }
            }
            const totalAmount = Math.round(daysCount * rate * 100) / 100;
            resultRows.push({
              rowKey: `${m.id}-t5-${rate}`,
              member: m,
              marks,
              daysCount,
              effectiveRate: rate,
              rateDisplay: rate.toLocaleString(),
              totalAmount
            });
          }
        }
        return resultRows;
      }

      const mult = this.otForm.isDouble ? 2 : 1;
      const filters = Array.isArray(this.otForm.shiftFilters) ? this.otForm.shiftFilters : [];
      const filterSet = new Set(filters);
      const isShiftRateMode = this.otForm.rateMode === 'shift';
      const isDayTypeRateMode = this.otForm.rateMode === 'daytype';
      const shiftOtMap = new Map(
        (this.selectedGroup?.shift_types || []).map((st) => {
          const code = String(st.code || '').trim();
          const eligible = st.is_ot !== undefined ? Boolean(st.is_ot) : code !== 'X';
          return [code, eligible];
        })
      );
      const resultRows = [];
      for (const m of this.members) {
        const baseMemberRate = Number(this.otRatesByMember[m.id] ?? this.otForm.defaultRate) || 0;
        const effectiveMemberRate = baseMemberRate * mult;
        const dbHolidayRate = m.ot_rate_holiday !== null && m.ot_rate_holiday !== undefined && m.ot_rate_holiday !== ''
          ? Number(m.ot_rate_holiday)
          : baseMemberRate;
        const dbWorkdayRate = m.ot_rate_workday !== null && m.ot_rate_workday !== undefined && m.ot_rate_workday !== ''
          ? Number(m.ot_rate_workday)
          : dbHolidayRate;
        const dbSpecialRate = m.ot_rate_special !== null && m.ot_rate_special !== undefined && m.ot_rate_special !== ''
          ? Number(m.ot_rate_special)
          : null;

        if (layoutMode === 'shifts3') {
          const periods = ['ช', 'บ', 'ด'];
          const periodBuckets = new Map(
            periods.map((p) => [p, { marksByDay: new Map(), daysCount: 0, totalAmount: 0, rate: null }])
          );
          let fallbackRate = effectiveMemberRate;
          if (isShiftRateMode && filters.length > 0) {
            fallbackRate = (Number(this.otRatesByShift[filters[0]] ?? this.otForm.defaultRate) || 0) * mult;
          } else if (isDayTypeRateMode) {
            fallbackRate = this.otForm.isDouble
              ? dbSpecialRate !== null
                ? dbSpecialRate
                : dbHolidayRate * 2
              : dbHolidayRate;
          }

          for (const d of this.daysInMonth) {
            const rawVal = String(m.duties?.[String(d)] || '').trim();
            if (!rawVal) continue;
            const dayCodes = this.parseShiftCodes(rawVal);
            const matchedCodes = dayCodes.filter((code) => {
              const isOtShift = shiftOtMap.has(code) ? shiftOtMap.get(code) : code !== 'X';
              if (!isOtShift) return false;
              if (filterSet.size > 0 && !filterSet.has(code)) return false;
              return true;
            });
            if (matchedCodes.length === 0) continue;
            const isHol = this.isHolidayOrWeekend(d);
            if (this.otForm.countMode === 'holidays' && !isHol) continue;

            for (const code of matchedCodes) {
              let dayRate = effectiveMemberRate;
              if (isShiftRateMode) {
                dayRate = (Number(this.otRatesByShift[code] ?? this.otForm.defaultRate) || 0) * mult;
              } else if (isDayTypeRateMode) {
                dayRate = isHol ? dbHolidayRate : dbWorkdayRate;
                if (this.otForm.isDouble) {
                  dayRate = dbSpecialRate !== null ? dbSpecialRate : dayRate * 2;
                }
              }
              const targetPeriods = this.otForm.expandShiftPeriods
                ? this.expandShiftToPeriods(code, isHol)
                : [this.mapShiftToPeriod(code)];
              for (const period of targetPeriods) {
                const bucket = periodBuckets.get(period);
                bucket.daysCount++;
                bucket.totalAmount += dayRate;
                if (bucket.rate === null) bucket.rate = dayRate;
                if (!bucket.marksByDay.has(d)) bucket.marksByDay.set(d, []);
                bucket.marksByDay.get(d).push(period);
              }
            }
          }

          if (this.otForm.layoutMode === 'shifts3' && this.otForm.onlyActiveInShifts3) {
            const hasAnyShift = Array.from(periodBuckets.values()).some((b) => b.daysCount > 0);
            const hasAnyOverrideAdd = periods.some((p) =>
              this.daysInMonth.some((d) => this.shifts3Overrides[`${m.id}_${p}_${d}`] === '1')
            );
            if (!hasAnyShift && !hasAnyOverrideAdd) continue;
          }

          for (const period of periods) {
            const bucket = periodBuckets.get(period);
            const marks = {};
            for (const [d, arr] of bucket.marksByDay.entries()) {
              marks[d] = arr.join('/');
            }
            for (const d of this.daysInMonth) {
              const ovr = this.shifts3Overrides[`${m.id}_${period}_${d}`];
              if (ovr === '0') {
                delete marks[d];
              } else if (ovr === '1') {
                marks[d] = period;
              }
            }
            const displayRate = bucket.rate !== null ? bucket.rate : fallbackRate;
            const effectiveDaysCount = Object.keys(marks).length;
            resultRows.push({
              rowKey: `${m.id}-s3-${period}`,
              member: m,
              periodLabel: period,
              marks,
              daysCount: effectiveDaysCount,
              effectiveRate: displayRate,
              rateDisplay: displayRate.toLocaleString(),
              totalAmount: effectiveDaysCount * displayRate
            });
          }
          continue;
        }

        // Group entries by rate so different rates (e.g. 340 vs 85) appear on separate rows
        const rateBuckets = new Map();
        for (const d of this.daysInMonth) {
          const rawVal = String(m.duties?.[String(d)] || '').trim();
          if (!rawVal) continue;
          const dayCodes = this.parseShiftCodes(rawVal);
          const matchedCodes = dayCodes.filter((code) => {
            const isOtShift = shiftOtMap.has(code) ? shiftOtMap.get(code) : code !== 'X';
            if (!isOtShift) return false;
            if (filterSet.size > 0 && !filterSet.has(code)) return false;
            return true;
          });
          if (matchedCodes.length === 0) continue;
          const isHol = this.isHolidayOrWeekend(d);
          if (this.otForm.countMode === 'holidays' && !isHol) continue;

          for (const code of matchedCodes) {
            let dayRate = effectiveMemberRate;
            if (isShiftRateMode) {
              dayRate = (Number(this.otRatesByShift[code] ?? this.otForm.defaultRate) || 0) * mult;
            } else if (isDayTypeRateMode) {
              dayRate = isHol ? dbHolidayRate : dbWorkdayRate;
              if (this.otForm.isDouble) {
                dayRate = dbSpecialRate !== null ? dbSpecialRate : dayRate * 2;
              }
            }
            if (!rateBuckets.has(dayRate)) {
              rateBuckets.set(dayRate, { marksByDay: new Map(), daysCount: 0 });
            }
            const bucket = rateBuckets.get(dayRate);
            bucket.daysCount++;
            if (!bucket.marksByDay.has(d)) bucket.marksByDay.set(d, []);
            bucket.marksByDay.get(d).push(isHol ? 'O' : code);
          }
        }

        for (const [rate, bucket] of rateBuckets.entries()) {
          if (bucket.daysCount <= 0) continue;
          const marks = {};
          for (const [d, arr] of bucket.marksByDay.entries()) {
            marks[d] = arr.join('/');
          }
          resultRows.push({
            rowKey: `${m.id}-${rate}`,
            member: m,
            marks,
            daysCount: bucket.daysCount,
            effectiveRate: rate,
            rateDisplay: rate.toLocaleString(),
            totalAmount: bucket.daysCount * rate
          });
        }
      }
      return resultRows;
    },
    otReportEmployees() {
      const grouped = [];
      const byMemberId = new Map();
      for (const r of this.otReportRows) {
        const mid = r.member.id;
        if (!byMemberId.has(mid)) {
          const entry = { member: r.member, breakdowns: [], totalAmount: 0 };
          byMemberId.set(mid, entry);
          grouped.push(entry);
        }
        const entry = byMemberId.get(mid);
        entry.breakdowns.push(r);
        entry.totalAmount += r.totalAmount;
      }
      return grouped;
    },
    otTotalDaysAll() {
      return this.otReportRows.reduce((s, r) => s + r.daysCount, 0);
    },
    otTotalAmountAll() {
      return this.otReportRows.reduce((s, r) => s + r.totalAmount, 0);
    },
    evidenceShiftLabel() {
      const filters = Array.isArray(this.evidenceForm.shiftFilters) ? this.evidenceForm.shiftFilters : [];
      if (filters.length === 0) return '';
      if (filters.length === 1) {
        const code = filters[0];
        const found = this.otEligibleShifts.find((s) => s.code === code);
        return found && found.label !== found.code ? `เวร ${found.code} (${found.label})` : `เวร ${code}`;
      }
      return `เวร ${filters.join(', ')}`;
    },
    evidenceRows() {
      const filters = Array.isArray(this.evidenceForm.shiftFilters) ? this.evidenceForm.shiftFilters : [];
      const filterSet = new Set(filters);
      const shiftOtMap = new Map(
        (this.selectedGroup?.shift_types || []).map((st) => {
          const code = String(st.code || '').trim();
          const eligible = st.is_ot !== undefined ? Boolean(st.is_ot) : code !== 'X';
          return [code, eligible];
        })
      );
      return this.members
        .map((m) => {
          const requestMarks = {};
          const actualMarks = {};
          const dutyDates = [];
          let daysCount = 0;
          for (const d of this.daysInMonth) {
            const rawVal = String(m.duties?.[String(d)] || '').trim();
            if (!rawVal) continue;
            const dayCodes = this.parseShiftCodes(rawVal);
            const matchedCodes = dayCodes.filter((code) => {
              const isOtShift = shiftOtMap.has(code) ? shiftOtMap.get(code) : code !== 'X';
              if (!isOtShift) return false;
              if (filterSet.size > 0 && !filterSet.has(code)) return false;
              return true;
            });
            if (matchedCodes.length === 0) continue;
            const isHol = this.isHolidayOrWeekend(d);
            if (this.evidenceForm.countMode === 'holidays' && !isHol) continue;
            requestMarks[d] = matchedCodes.length === 1 ? 'X' : matchedCodes.join('/');
            actualMarks[d] = matchedCodes.length === 1 ? (isHol ? 'O' : matchedCodes[0]) : matchedCodes.join('/');
            dutyDates.push({ day: d, isHol, codes: matchedCodes });
            daysCount += matchedCodes.length;
          }
          return {
            member: m,
            requestMarks,
            actualMarks,
            dutyDates,
            daysCount
          };
        })
        .filter((r) => r.daysCount > 0);
    },
    performancePrintRows() {
      const baseRows = !this.evidenceForm.memberId
        ? this.evidenceRows
        : this.evidenceRows.filter((r) => String(r.member.id) === String(this.evidenceForm.memberId));

      const g = this.selectedGroup;
      const fk =
        (Array.isArray(this.evidenceForm.shiftFilters) ? this.evidenceForm.shiftFilters : [])
          .slice()
          .sort()
          .join('_') || 'all';
      let ovrMap = {};
      if (g && this.evidenceForm.timeMode === 'shifts3') {
        try {
          ovrMap =
            JSON.parse(
              localStorage.getItem(`dept_ot_shifts3_ovr_${g.id}_${this.selectedYear}_${this.selectedMonth}_${fk}`) || '{}'
            ) || {};
        } catch {
          ovrMap = {};
        }
      }

      const periodTimeMap = {
        ช: this.evidenceForm.morningTime || '08.00 - 16.00 น.',
        บ: this.evidenceForm.afternoonTime || '16.00 - 24.00 น.',
        ด: this.evidenceForm.nightTime || '24.00 - 08.00 น.'
      };
      const periodNameMap = { ช: 'เวรเช้า', บ: 'เวรบ่าย', ด: 'เวรดึก' };

      return baseRows
        .map((row) => {
          const perfEntries = [];
          if (this.evidenceForm.timeMode !== 'shifts3') {
            for (const dt of row.dutyDates) {
              perfEntries.push({
                key: `${dt.day}`,
                day: dt.day,
                timeText: dt.isHol ? this.evidenceForm.holidayTime : this.evidenceForm.workdayTime,
                resultText: `${this.evidenceForm.workResultText} (${dt.codes.join('/')})`
              });
            }
          } else {
            const byDay = new Map(row.dutyDates.map((dt) => [dt.day, dt]));
            for (const d of this.daysInMonth) {
              const dt = byDay.get(d);
              const activeSet = new Set();
              const dayCodes = dt ? dt.codes : [];
              const isHol = dt ? dt.isHol : this.isHolidayOrWeekend(d);
              for (const code of dayCodes) {
                for (const p of this.expandShiftToPeriods(code, isHol)) {
                  activeSet.add(p);
                }
              }
              for (const p of ['ช', 'บ', 'ด']) {
                const ovr = ovrMap[`${row.member.id}_${p}_${d}`];
                if (ovr === '0') activeSet.delete(p);
                else if (ovr === '1') activeSet.add(p);
              }
              const orderedPeriods = ['ช', 'บ', 'ด'].filter((p) => activeSet.has(p));
              if (orderedPeriods.length === 0) continue;

              const codeSuffix = dayCodes.length > 0 ? ` (${dayCodes.join('/')})` : '';
              if (this.evidenceForm.splitShiftLines) {
                for (const p of orderedPeriods) {
                  perfEntries.push({
                    key: `${d}-${p}`,
                    day: d,
                    timeText: periodTimeMap[p],
                    resultText: `${this.evidenceForm.workResultText}${codeSuffix} — ${periodNameMap[p]}`
                  });
                }
              } else {
                perfEntries.push({
                  key: `${d}-all`,
                  day: d,
                  timeText: orderedPeriods.map((p) => periodTimeMap[p]).join('\n'),
                  resultText: `${this.evidenceForm.workResultText}${codeSuffix} (${orderedPeriods.join('/')})`
                });
              }
            }
          }
          const blankCount = perfEntries.length >= 14 ? 1 : Math.min(4, Math.max(1, 12 - perfEntries.length));
          return {
            ...row,
            perfEntries,
            blankCount
          };
        })
        .filter((r) => r.perfEntries.length > 0);
    },
    displaySchedulerName() {
      const saved = String(this.selectedGroup?.scheduler_name || '').trim();
      if (saved) return saved;
      return localStorage.getItem('user_name') || '............................................';
    },
    displaySchedulerPosition() {
      const saved = String(this.selectedGroup?.scheduler_position || '').trim();
      if (saved) return saved;
      const myName = (localStorage.getItem('user_name') || '').replace(/\s+/g, '');
      if (myName) {
        const me = this.members.find(
          (m) => String(m.person_name || '').replace(/\s+/g, '') === myName
        );
        if (me?.position_name) return me.position_name;
      }
      return '';
    },
    resolvedPrintLeader() {
      const g = this.selectedGroup;
      if (!g) return { name: '....................................', pos: '', role: '' };
      if (String(this.printLeaderForm.groupId) === String(g.id)) {
        return {
          name: this.printLeaderForm.name || '....................................',
          pos: this.printLeaderForm.pos || '',
          role: this.printLeaderForm.role || ''
        };
      }
      let saved = null;
      try {
        saved = JSON.parse(localStorage.getItem(`dept_schedule_print_leader_${g.id}`) || 'null');
      } catch {
        saved = null;
      }
      return {
        name: (saved?.name !== undefined ? saved.name : g.leader_name) || '....................................',
        pos: saved?.pos !== undefined ? saved.pos : this.getNormalizedLeaderPos(g),
        role: saved?.role !== undefined ? saved.role : this.getDefaultLeaderRole(g)
      };
    },
    displayLeaderName() {
      return this.resolvedPrintLeader.name;
    },
    displayLeaderPosition() {
      return this.resolvedPrintLeader.pos;
    },
    displayLeaderRole() {
      return this.resolvedPrintLeader.role;
    },
    schedulerStaffOptions() {
      if (!this.allStaff || !this.allStaff.length) return [];
      if (this.groupForm.department_id) {
        const deptList = this.allStaff.filter(
          (s) => String(s.HR_DEPARTMENT_SUB_ID) === String(this.groupForm.department_id)
        );
        if (deptList.length > 0) return deptList;
      }
      return this.allStaff.slice(0, 100);
    },
    selectedSchedulerStaffId() {
      const name = String(this.groupForm.scheduler_name || '').trim();
      if (!name) return '';
      const matched = this.schedulerStaffOptions.find(
        (s) => String(s.FULLNAME || '').trim() === name
      );
      return matched ? String(matched.ID) : '';
    },
    filteredPermStaffOptions() {
      const assignedIds = new Set(this.groupUsers.map((u) => String(u.user_id)));
      let list = this.allStaff.filter((s) => !assignedIds.has(String(s.ID)));
      if (!this.showAllPermStaff && this.selectedGroup?.department_id) {
        list = list.filter(
          (s) => String(s.HR_DEPARTMENT_SUB_ID) === String(this.selectedGroup.department_id)
        );
      }
      const q = this.permUserSearch.trim().toLowerCase();
      if (q) {
        list = list.filter(
          (s) =>
            String(s.FULLNAME || '')
              .toLowerCase()
              .includes(q) ||
            String(s.HR_DEPARTMENT_SUB_NAME || '')
              .toLowerCase()
              .includes(q)
        );
      }
      return list.slice(0, 80);
    },
    daysInMonth() {
      const days = new Date(this.selectedYear, this.selectedMonth, 0).getDate();
      return Array.from({ length: days }, (_, i) => i + 1);
    },
    isCurrentMonth() {
      const now = new Date();
      return this.selectedYear === now.getFullYear() && this.selectedMonth === now.getMonth() + 1;
    },
    currentDay() {
      return new Date().getDate();
    },
    todayOnCall() {
      if (!this.isCurrentMonth) return [];
      const d = String(this.currentDay);
      const list = [];
      for (const m of this.members) {
        const shift = m.duties?.[d];
        if (shift) list.push({ member: m, shift });
      }
      return list;
    },
    filteredStaffOptions() {
      const existingNames = new Set(this.members.map((m) => m.person_name.trim()));
      let list = this.allStaff.filter((s) => !existingNames.has(String(s.FULLNAME || '').trim()));
      if (!this.showAllStaff && this.selectedGroup?.department_id) {
        list = list.filter(
          (s) => String(s.HR_DEPARTMENT_SUB_ID) === String(this.selectedGroup.department_id)
        );
      }
      const q = this.staffSearch.trim().toLowerCase();
      if (q) {
        list = list.filter(
          (s) =>
            String(s.FULLNAME || '')
              .toLowerCase()
              .includes(q) ||
            String(s.HR_DEPARTMENT_SUB_NAME || '')
              .toLowerCase()
              .includes(q)
        );
      }
      return list.slice(0, 100);
    }
  },
  async mounted() {
    await Promise.all([this.loadUserProfile(), this.fetchDepartmentsAndStaff()]);
    if (!this.currentUserDeptId && this.currentUserId && this.allStaff.length > 0) {
      const me = this.allStaff.find((s) => String(s.ID) === String(this.currentUserId));
      if (me?.HR_DEPARTMENT_SUB_ID) {
        this.currentUserDeptId = String(me.HR_DEPARTMENT_SUB_ID);
      }
    }
    await this.fetchGroups();
    if (this.$route.query.create === '1' && this.isSystemAdmin) {
      this.openGroupModal();
    } else if (this.groups.length > 0) {
      const qId = this.$route.query.group_id;
      const found = qId ? this.groups.find((g) => String(g.id) === String(qId)) : null;
      this.selectedGroupId = found ? found.id : this.groups[0].id;
      this.activeBrush = (found || this.groups[0]).shift_types?.[0]?.code || 'ช';
      await this.fetchSchedule();
    }
  },
  methods: {
    async loadUserProfile() {
      try {
        const res = await axios.get('/api-hosoffice/get_user_profile.php');
        if (res.data?.status === 'success') {
          this.currentUserId = String(res.data.id || res.data.user_id || this.currentUserId || '');
          this.currentUserDeptId = String(
            res.data.department_sub_id || res.data.HR_DEPARTMENT_SUB_ID || ''
          );
          const perms = String(res.data.access_user || '').split(':');
          this.isSystemAdmin = perms.includes('administrator');
        }
      } catch (err) {
        console.error('Failed to load user profile:', err);
      }
    },
    authPayload() {
      return {
        user_id: this.currentUserId || '',
        user_department_id: this.currentUserDeptId || '',
        is_admin: this.isSystemAdmin ? 1 : 0
      };
    },
    async fetchGroups() {
      try {
        const res = await axios.get('/api-digital/dept_schedule/api.php', {
          params: { action: 'groups', ...this.authPayload() }
        });
        if (res.data?.status === 'success') {
          this.groups = res.data.data || [];
        }
      } catch (err) {
        console.error('Failed to load schedule groups:', err);
      }
    },
    async fetchDepartmentsAndStaff() {
      try {
        const [deptRes, staffRes, mophRes] = await Promise.all([
          axios.get('/api-hosoffice/departments.php').catch(() => null),
          axios.get('/api-hosoffice/get_all_staff.php').catch(() => null),
          axios.get('/api-digital/dept_schedule/api.php?action=moph_channels').catch(() => null)
        ]);
        if (deptRes?.data?.status === 'success') {
          this.departments = deptRes.data.data || [];
        } else if (Array.isArray(deptRes?.data)) {
          this.departments = deptRes.data;
        }
        if (staffRes?.data?.status === 'success') {
          this.allStaff = staffRes.data.data || [];
        } else if (Array.isArray(staffRes?.data)) {
          this.allStaff = staffRes.data;
        }
        if (mophRes?.data?.status === 'success') {
          this.mophChannels = mophRes.data.data || [];
        }
      } catch (err) {
        console.error('Failed to load departments/staff:', err);
      }
    },
    async fetchSchedule() {
      if (!this.selectedGroupId) return;
      this.multiShiftMode = localStorage.getItem(`dept_multi_shift_${this.selectedGroupId}`) === '1';
      if (String(this.$route.query.group_id || '') !== String(this.selectedGroupId)) {
        this.$router.replace({
          query: { ...this.$route.query, group_id: this.selectedGroupId, create: undefined }
        });
      }
      this.loading = true;
      this.fetchHolidays();
      try {
        const res = await axios.get('/api-digital/dept_schedule/api.php', {
          params: {
            action: 'get_schedule',
            group_id: this.selectedGroupId,
            year: this.selectedYear,
            month: this.selectedMonth,
            ...this.authPayload()
          }
        });
        if (res.data?.status === 'success') {
          this.members = res.data.data.members || [];
          this.lockInfo = res.data.data.lock_info || null;
          this.isLocked = Boolean(this.lockInfo?.is_locked);
          const shifts = res.data.data.group?.shift_types || [];
          if (
            shifts.length > 0 &&
            !shifts.some((s) => s.code === this.activeBrush) &&
            this.activeBrush !== ''
          ) {
            this.activeBrush = shifts[0].code;
          }
        }
      } catch (err) {
        console.error('Failed to load schedule:', err);
      } finally {
        this.loading = false;
      }
    },
    openGroupModal(group = null) {
      if (group) {
        const parsedDays = String(group.notify_days || '1,2,3,4,5,6,7')
          .split(',')
          .map(Number)
          .filter((n) => n >= 1 && n <= 7);
        const mappedShifts = JSON.parse(JSON.stringify(group.shift_types || [])).map((st) => ({
          ...st,
          is_ot: st.is_ot !== undefined ? Boolean(st.is_ot) : String(st.code || '').trim() !== 'X',
          ot_group: String(st.ot_group || '').trim(),
          ot_rate: st.ot_rate !== undefined && st.ot_rate !== '' && st.ot_rate !== null ? Number(st.ot_rate) : ''
        }));
        const allCodes = mappedShifts.map((s) => String(s.code || '').trim()).filter(Boolean);
        const savedNotifyCodes = Array.isArray(group.notify_shift_codes)
          ? group.notify_shift_codes.map((c) => String(c).trim()).filter((c) => allCodes.includes(c))
          : [];
        this.groupForm = {
          id: group.id,
          department_id: group.department_id || '',
          department_name: group.department_name,
          title: group.title,
          notify_channel: group.notify_channel || '',
          notify_enabled: Number(group.notify_enabled) === 1,
          notify_days: parsedDays.length > 0 ? parsedDays : [1, 2, 3, 4, 5, 6, 7],
          notify_time: group.notify_time || '08:00',
          notify_shift_codes: savedNotifyCodes.length > 0 ? savedNotifyCodes : allCodes,
          scheduler_name: group.scheduler_name || '',
          scheduler_position: group.scheduler_position || '',
          shift_types: mappedShifts
        };
      } else {
        this.groupForm = {
          id: 0,
          department_id: '',
          department_name: '',
          title: '',
          notify_channel: '',
          notify_enabled: false,
          notify_days: [1, 2, 3, 4, 5, 6, 7],
          notify_time: '08:00',
          notify_shift_codes: ['ช', 'บ', 'ด', 'Call'],
          scheduler_name: '',
          scheduler_position: '',
          shift_types: [
            { code: 'ช', label: 'เวรเช้า', color: '#0ea5e9', is_ot: true },
            { code: 'บ', label: 'เวรบ่าย', color: '#f59e0b', is_ot: true },
            { code: 'ด', label: 'เวรดึก', color: '#6366f1', is_ot: true },
            { code: 'Call', label: 'On-Call', color: '#10b981', is_ot: true }
          ]
        };
      }
      this.showGroupModal = true;
    },
    onSelectDepartment() {
      const dept = this.departments.find(
        (d) => String(d.HR_DEPARTMENT_SUB_ID) === String(this.groupForm.department_id)
      );
      if (dept) {
        this.groupForm.department_name = dept.HR_DEPARTMENT_SUB_NAME;
        if (!this.groupForm.title) {
          this.groupForm.title = `ตารางเวร ${dept.HR_DEPARTMENT_SUB_NAME}`;
        }
      }
    },
    addShiftTypeRow() {
      this.groupForm.shift_types.push({ code: '', label: '', color: '#64748b', is_ot: true, ot_group: '', ot_rate: '' });
    },
    hasDepartmentSchedule(deptId) {
      if (!deptId) return false;
      return this.groups.some((g) => String(g.department_id) === String(deptId));
    },
    async saveGroup() {
      if (!this.groupForm.department_name.trim() || !this.groupForm.title.trim()) {
        Swal.fire('กรอกข้อมูลไม่ครบ', 'กรุณาระบุชื่อกลุ่มงานและชื่อตารางเวร', 'warning');
        return;
      }
      const validShifts = this.groupForm.shift_types
        .filter((s) => s.code.trim() !== '')
        .map((s) => ({
          ...s,
          code: s.code.trim(),
          ot_group: s.is_ot ? String(s.ot_group || '').trim() : '',
          ot_rate: s.is_ot && s.ot_rate !== '' && s.ot_rate !== null && s.ot_rate !== undefined ? Number(s.ot_rate) : ''
        }));
      if (validShifts.length === 0) {
        Swal.fire('กรอกข้อมูลไม่ครบ', 'กรุณาระบุรหัสเวรอย่างน้อย 1 รายการ', 'warning');
        return;
      }

      this.saving = true;
      try {
        const res = await axios.post('/api-digital/dept_schedule/api.php', {
          action: 'save_group',
          id: this.groupForm.id,
          department_id: this.groupForm.department_id || null,
          department_name: this.groupForm.department_name.trim(),
          title: this.groupForm.title.trim(),
          notify_channel: this.groupForm.notify_channel || '',
          notify_enabled: this.groupForm.notify_enabled ? 1 : 0,
          notify_days: this.groupForm.notify_days,
          notify_time: this.groupForm.notify_time || '08:00',
          notify_shift_codes: this.groupForm.notify_shift_codes,
          scheduler_name: this.groupForm.scheduler_name || '',
          scheduler_position: this.groupForm.scheduler_position || '',
          shift_types: validShifts,
          created_by: this.currentUserId || null,
          ...this.authPayload()
        });
        if (res.data?.status === 'success') {
          const savedId = res.data.id;
          const shiftRates = {};
          let hasExplicitShiftRate = false;
          for (const s of validShifts) {
            if (s.is_ot && s.ot_rate !== '' && s.ot_rate !== null && !Number.isNaN(Number(s.ot_rate))) {
              shiftRates[s.code] = Number(s.ot_rate);
              hasExplicitShiftRate = true;
            }
          }
          if (hasExplicitShiftRate && savedId) {
            localStorage.setItem(`dept_ot_shift_rates_${savedId}`, JSON.stringify(shiftRates));
            localStorage.setItem(`dept_ot_rate_mode_${savedId}`, 'shift');
          }
          this.showGroupModal = false;
          await this.fetchGroups();
          this.selectedGroupId = res.data.id;
          await this.fetchSchedule();
        } else {
          Swal.fire('ไม่สำเร็จ', res.data?.message || 'บันทึกไม่สำเร็จ', 'error');
        }
      } catch (err) {
        Swal.fire('ข้อผิดพลาด', 'ไม่สามารถบันทึกกลุ่มตารางเวรได้', 'error');
      } finally {
        this.saving = false;
      }
    },
    async deleteGroup() {
      const cf = await Swal.fire({
        title: 'ยืนยันการลบกลุ่มตารางเวร?',
        text: 'ตารางเวรนี้จะถูกซ่อนออกจากรายการ',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'ลบ',
        cancelButtonText: 'ยกเลิก'
      });
      if (!cf.isConfirmed) return;

      await axios.post('/api-digital/dept_schedule/api.php', {
        action: 'delete_group',
        id: this.groupForm.id,
        ...this.authPayload()
      });
      this.showGroupModal = false;
      await this.fetchGroups();
      this.selectedGroupId = this.groups[0]?.id || '';
      if (this.selectedGroupId) {
        await this.fetchSchedule();
      } else {
        this.members = [];
      }
    },
    openAddMemberModal() {
      this.staffSearch = '';
      this.selectedStaffToAdd = [];
      this.manualMemberName = '';
      this.manualMemberPhone = '';
      this.showAllStaff = !this.selectedGroup?.department_id;
      this.showMemberModal = true;
    },
    async confirmAddMembers() {
      if (this.selectedStaffToAdd.length === 0) return;
      this.saving = true;
      try {
        await axios.post('/api-digital/dept_schedule/api.php', {
          action: 'add_members',
          group_id: this.selectedGroupId,
          members: this.selectedStaffToAdd.map((s) => ({
            person_id: s.ID,
            person_name: s.FULLNAME,
            phone: s.HR_PHONE || ''
          })),
          ...this.authPayload()
        });
        this.showMemberModal = false;
        await this.fetchSchedule();
      } finally {
        this.saving = false;
      }
    },
    async addManualMember() {
      const name = this.manualMemberName.trim();
      if (!name) return;
      this.saving = true;
      try {
        await axios.post('/api-digital/dept_schedule/api.php', {
          action: 'add_members',
          group_id: this.selectedGroupId,
          members: [{ person_id: null, person_name: name, phone: this.manualMemberPhone.trim() }],
          ...this.authPayload()
        });
        this.manualMemberName = '';
        this.manualMemberPhone = '';
        await this.fetchSchedule();
      } finally {
        this.saving = false;
      }
    },
    async removeMember(member) {
      const cf = await Swal.fire({
        title: `นำ "${member.person_name}" ออกจากตารางเวร?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'นำออก',
        cancelButtonText: 'ยกเลิก'
      });
      if (!cf.isConfirmed) return;

      await axios.post('/api-digital/dept_schedule/api.php', {
        action: 'remove_member',
        member_id: member.id
      });
      await this.fetchSchedule();
    },
    async moveMember(idx, dir) {
      const targetIdx = idx + dir;
      if (targetIdx < 0 || targetIdx >= this.members.length) return;
      const list = [...this.members];
      const [moved] = list.splice(idx, 1);
      list.splice(targetIdx, 0, moved);
      this.members = list;
      try {
        const res = await axios.post('/api-digital/dept_schedule/api.php', {
          action: 'reorder_members',
          group_id: this.selectedGroupId,
          member_ids: list.map((m) => m.id),
          ...this.authPayload()
        });
        if (res.data?.status !== 'success') {
          Swal.fire('ไม่สามารถบันทึกลำดับได้', res.data?.message || 'เกิดข้อผิดพลาด', 'error');
          await this.fetchSchedule();
        }
      } catch (err) {
        console.error('Reorder failed:', err);
        await this.fetchSchedule();
      }
    },
    parseShiftCodes(val) {
      return String(val || '')
        .split('/')
        .map((s) => s.trim())
        .filter(Boolean);
    },
    toggleMultiShiftMode() {
      this.multiShiftMode = !this.multiShiftMode;
      if (this.selectedGroupId) {
        localStorage.setItem(`dept_multi_shift_${this.selectedGroupId}`, this.multiShiftMode ? '1' : '0');
      }
    },
    async toggleCell(member, day) {
      const dayKey = String(day);
      const current = member.duties?.[dayKey] || '';
      let nextVal = '';

      if (this.multiShiftMode) {
        const brush = String(this.activeBrush || '').trim();
        if (!brush) {
          nextVal = '';
        } else if (brush.toUpperCase() === 'X') {
          nextVal = current === brush ? '' : brush;
        } else {
          const order = (this.selectedGroup?.shift_types || []).map((st) => String(st.code || '').trim());
          let codes = this.parseShiftCodes(current).filter((c) => c.toUpperCase() !== 'X');
          if (codes.includes(brush)) {
            codes = codes.filter((c) => c !== brush);
          } else if (codes.length < 3) {
            codes.push(brush);
          } else {
            Swal.fire({
              toast: true,
              position: 'top-end',
              icon: 'warning',
              title: 'ลงได้สูงสุด 3 เวรต่อวัน',
              showConfirmButton: false,
              timer: 1600
            });
            return;
          }
          codes.sort((a, b) => {
            const ia = order.indexOf(a);
            const ib = order.indexOf(b);
            return (ia === -1 ? 999 : ia) - (ib === -1 ? 999 : ib);
          });
          nextVal = codes.join('/');
        }
      } else {
        nextVal = current === this.activeBrush ? '' : this.activeBrush;
      }

      if (!member.duties) member.duties = {};
      if (nextVal === '') {
        delete member.duties[dayKey];
      } else {
        member.duties[dayKey] = nextVal;
      }

      try {
        await axios.post('/api-digital/dept_schedule/api.php', {
          action: 'set_cell',
          group_id: this.selectedGroupId,
          member_id: member.id,
          year: this.selectedYear,
          month: this.selectedMonth,
          day,
          shift_code: nextVal,
          ...this.authPayload()
        });
      } catch (err) {
        console.error('Failed to save shift cell:', err);
      }
    },
    async copyPrevMonth() {
      const cf = await Swal.fire({
        title: 'คัดลอกตารางเวรจากเดือนก่อน?',
        text: 'ข้อมูลเวรจากเดือนก่อนหน้าจะถูกคัดลอกมาลงในเดือนที่เลือก',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'คัดลอก',
        cancelButtonText: 'ยกเลิก'
      });
      if (!cf.isConfirmed) return;

      const res = await axios.post('/api-digital/dept_schedule/api.php', {
        action: 'copy_prev_month',
        group_id: this.selectedGroupId,
        year: this.selectedYear,
        month: this.selectedMonth,
        ...this.authPayload()
      });
      if (res.data?.status === 'success') {
        Swal.fire('สำเร็จ', `คัดลอกข้อมูลเวร ${res.data.copied} ช่องเรียบร้อย`, 'success');
        await this.fetchSchedule();
      } else {
        Swal.fire('ไม่พบข้อมูล', res.data?.message || 'ไม่มีข้อมูลในเดือนก่อนหน้า', 'info');
      }
    },
    getShiftColor(code) {
      const firstCode = this.parseShiftCodes(code)[0] || code;
      const st = this.selectedGroup?.shift_types?.find((s) => s.code === firstCode);
      return st?.color || '#4f46e5';
    },
    countMemberShifts(member) {
      let total = 0;
      for (const val of Object.values(member.duties || {})) {
        for (const c of this.parseShiftCodes(val)) {
          if (c.toUpperCase() !== 'X') total++;
        }
      }
      return total;
    },
    countMemberOtShifts(member) {
      const otCodes = new Set(this.otEligibleShifts.map((s) => s.code));
      let total = 0;
      for (const val of Object.values(member.duties || {})) {
        for (const c of this.parseShiftCodes(val)) {
          if (otCodes.has(c)) total++;
        }
      }
      return total;
    },
    isToday(day) {
      return this.isCurrentMonth && day === this.currentDay;
    },
    async toggleScheduleLock(lock) {
      if (!this.selectedGroupId) return;
      this.togglingLock = true;
      try {
        const res = await axios.post('/api-digital/dept_schedule/api.php?action=toggle_lock', {
          group_id: this.selectedGroupId,
          year: this.selectedYear,
          month: this.selectedMonth,
          is_locked: lock ? 1 : 0,
          locked_by: localStorage.getItem('user_name') || '',
          ...this.authPayload()
        });
        if (res.data?.status === 'success') {
          this.lockInfo = res.data.data || null;
          this.isLocked = Boolean(this.lockInfo?.is_locked);
          Swal.fire({
            toast: true,
            position: 'top-end',
            icon: this.isLocked ? 'success' : 'info',
            title: this.isLocked ? 'ล็อกตารางเวรเรียบร้อยแล้ว' : 'ปลดล็อกตารางเวรแล้ว สามารถแก้ไขได้',
            showConfirmButton: false,
            timer: 1800
          });
        } else {
          Swal.fire('ข้อผิดพลาด', res.data?.message || 'ไม่สามารถเปลี่ยนสถานะล็อกได้', 'error');
        }
      } catch (err) {
        Swal.fire('ข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
      } finally {
        this.togglingLock = false;
      }
    },
    async fetchHolidays() {
      try {
        const res = await axios.get('/api-digital/duties/get_holidays.php', {
          params: {
            year: this.selectedYear,
            month: this.selectedMonth
          }
        });
        if (res.data?.status === 'success' && res.data.data) {
          this.monthHolidays = res.data.data;
        } else {
          this.monthHolidays = {};
        }
      } catch (err) {
        this.monthHolidays = {};
      }
    },
    getHolidayName(day) {
      return this.monthHolidays?.[String(day)] || '';
    },
    isHoliday(day) {
      return Boolean(this.monthHolidays?.[String(day)]);
    },
    isHolidayOrWeekend(day) {
      return this.isWeekend(day) || this.isHoliday(day);
    },
    isWeekend(day) {
      const wd = new Date(this.selectedYear, this.selectedMonth - 1, day).getDay();
      return wd === 0 || wd === 6;
    },
    getThaiWeekdayShort(day) {
      const names = ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'];
      const wd = new Date(this.selectedYear, this.selectedMonth - 1, day).getDay();
      return names[wd];
    },
    exportExcel() {
      const rows = this.members.map((m) => {
        const obj = { 'ชื่อ - สกุล': m.person_name, ตำแหน่ง: m.position_name || '', เบอร์โทร: m.phone || '' };
        for (const d of this.daysInMonth) {
          obj[String(d)] = m.duties?.[String(d)] || '';
        }
        obj['รวม'] = this.countMemberShifts(m);
        return obj;
      });
      const ws = XLSX.utils.json_to_sheet(rows);
      const wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, 'Schedule');
      const fname = `${this.selectedGroup?.title || 'ตารางเวร'}_${this.months[this.selectedMonth - 1]}_${this.selectedYear + 543}.xlsx`;
      XLSX.writeFile(wb, fname);
    },
    setPrintPageRule(ruleCss) {
      let styleEl = document.getElementById('dept-schedule-print-page');
      if (!styleEl) {
        styleEl = document.createElement('style');
        styleEl.id = 'dept-schedule-print-page';
        document.head.appendChild(styleEl);
      }
      styleEl.textContent = ruleCss;
    },
    onSelectSchedulerStaff(staffId) {
      if (!staffId) return;
      const staff = this.allStaff.find((s) => String(s.ID) === String(staffId));
      if (staff) {
        this.groupForm.scheduler_name = staff.FULLNAME || '';
        this.groupForm.scheduler_position = staff.HR_POSITION_NAME || '';
      }
    },
    getNormalizedLeaderPos(g) {
      let pos = String(g?.leader_position || '').trim();
      if (pos.includes('รักษาการในตำแหน่งผู้อำนวยการ')) {
        pos = 'นายแพทย์ชำนาญการ รักษาการในตำแหน่ง';
      }
      return pos;
    },
    getDefaultLeaderRole(g) {
      if (!g) return '';
      if (g.leader_role) return String(g.leader_role).trim();
      const dept = String(g.main_department_name || g.department_name || '').trim();
      return dept ? `หัวหน้า${dept}` : '';
    },
    openPrintModal() {
      const g = this.selectedGroup;
      const gid = this.selectedGroupId || 'default';
      this.printNote = localStorage.getItem(`dept_schedule_print_note_${gid}`) || '';
      let saved = null;
      try {
        saved = JSON.parse(localStorage.getItem(`dept_schedule_print_leader_${gid}`) || 'null');
      } catch {
        saved = null;
      }
      this.printLeaderForm = {
        groupId: g ? g.id : gid,
        name: saved?.name !== undefined ? saved.name : (g?.leader_name || ''),
        pos: saved?.pos !== undefined ? saved.pos : this.getNormalizedLeaderPos(g),
        role: saved?.role !== undefined ? saved.role : this.getDefaultLeaderRole(g)
      };
      this.showPrintModal = true;
    },
    confirmPrintPage() {
      const gid = this.selectedGroupId || 'default';
      localStorage.setItem(`dept_schedule_print_note_${gid}`, this.printNote || '');
      localStorage.setItem(
        `dept_schedule_print_leader_${gid}`,
        JSON.stringify({
          name: this.printLeaderForm.name || '',
          pos: this.printLeaderForm.pos || '',
          role: this.printLeaderForm.role || ''
        })
      );
      this.showPrintModal = false;
      setTimeout(() => {
        this.printPage();
      }, 150);
    },
    printPage() {
      this.setPrintPageRule('@page { size: A4 landscape; margin: 10mm 14mm; }');
      window.print();
    },
    getMophChannelLabel(code) {
      if (!code) return '';
      const ch = this.mophChannels.find((c) => c.channel_code === code);
      return ch ? `${ch.channel_name} (${ch.channel_code})` : code;
    },
    toggleNotifyDay(val) {
      const idx = this.groupForm.notify_days.indexOf(val);
      if (idx >= 0) {
        if (this.groupForm.notify_days.length > 1) {
          this.groupForm.notify_days.splice(idx, 1);
        }
      } else {
        this.groupForm.notify_days.push(val);
        this.groupForm.notify_days.sort((a, b) => a - b);
      }
    },
    toggleNotifyShiftCode(code) {
      const idx = this.groupForm.notify_shift_codes.indexOf(code);
      if (idx >= 0) {
        if (this.groupForm.notify_shift_codes.length > 1) {
          this.groupForm.notify_shift_codes.splice(idx, 1);
        }
      } else {
        this.groupForm.notify_shift_codes.push(code);
      }
    },
    selectAllNotifyShifts() {
      this.groupForm.notify_shift_codes = this.groupForm.shift_types
        .map((s) => String(s.code || '').trim())
        .filter(Boolean);
    },
    selectOtNotifyShifts() {
      const otCodes = this.groupForm.shift_types
        .filter((s) => String(s.code || '').trim() !== '' && s.is_ot)
        .map((s) => String(s.code).trim());
      if (otCodes.length > 0) {
        this.groupForm.notify_shift_codes = otCodes;
      }
    },
    formatNotifyDays(daysStr) {
      const arr = String(daysStr || '1,2,3,4,5,6,7')
        .split(',')
        .map(Number)
        .filter((n) => n >= 1 && n <= 7);
      if (arr.length === 7) return 'ทุกวัน';
      if (arr.join(',') === '1,2,3,4,5') return 'จ-ศ';
      const names = { 1: 'จ', 2: 'อ', 3: 'พ', 4: 'พฤ', 5: 'ศ', 6: 'ส', 7: 'อา' };
      return arr.map((n) => names[n]).join(', ');
    },
    async sendTodayNotify() {
      if (!this.selectedGroupId) return;
      this.sendingNotify = true;
      try {
        const res = await axios.post('/api-digital/dept_schedule/api.php', {
          action: 'send_today_notify',
          group_id: this.selectedGroupId,
          ...this.authPayload()
        });
        if (res.data?.status === 'success') {
          Swal.fire(
            'ส่งแจ้งเตือนสำเร็จ',
            res.data.message || 'ส่งข้อมูลเข้า MOPH Notify เรียบร้อยแล้ว',
            'success'
          );
        } else {
          Swal.fire('ไม่สำเร็จ', res.data?.message || 'ไม่สามารถส่งแจ้งเตือนได้', 'warning');
        }
      } catch (err) {
        Swal.fire('ข้อผิดพลาด', 'เกิดข้อผิดพลาดในการส่งแจ้งเตือน MOPH Notify', 'error');
      } finally {
        this.sendingNotify = false;
      }
    },
    async testNotifyChannel() {
      if (!this.groupForm.notify_channel) return;
      this.sendingNotify = true;
      try {
        const res = await axios.post('/api-digital/dept_schedule/api.php', {
          action: 'test_notify',
          channel_code: this.groupForm.notify_channel,
          title: this.groupForm.title || this.groupForm.department_name || 'ตารางเวรกลุ่มงาน',
          group_id: this.groupForm.id || 0,
          notify_shift_codes: this.groupForm.notify_shift_codes,
          ...this.authPayload()
        });
        if (res.data?.status === 'success') {
          Swal.fire(
            'ทดสอบส่งสำเร็จ',
            res.data.message || 'ส่งข้อความทดสอบเข้า MOPH Notify เรียบร้อยแล้ว',
            'success'
          );
        } else {
          Swal.fire('ส่งไม่สำเร็จ', res.data?.message || 'ไม่สามารถส่งแจ้งเตือนได้', 'warning');
        }
      } catch (err) {
        Swal.fire('ข้อผิดพลาด', 'เกิดข้อผิดพลาดในการทดสอบส่ง MOPH Notify', 'error');
      } finally {
        this.sendingNotify = false;
      }
    },
    async openGroupSchedule(group) {
      this.selectedGroupId = group.id;
      this.viewMode = 'schedule';
      await this.fetchSchedule();
    },
    async openPermissionForGroup(group) {
      this.selectedGroupId = group.id;
      await this.openPermissionModal();
    },
    async openPermissionModal() {
      this.permUserSearch = '';
      this.showAllPermStaff = !this.selectedGroup?.department_id;
      this.permForm = { target_user_id: '', access_level: 'STAFF' };
      this.showPermissionModal = true;
      await this.fetchGroupUsers();
    },
    async fetchGroupUsers() {
      if (!this.selectedGroupId) return;
      try {
        const res = await axios.get('/api-digital/dept_schedule/api.php', {
          params: { action: 'group_users', group_id: this.selectedGroupId }
        });
        if (res.data?.status === 'success') {
          this.groupUsers = res.data.data || [];
        }
      } catch (err) {
        console.error('Failed to fetch group users:', err);
      }
    },
    async saveGroupUserPermission() {
      const staff = this.allStaff.find(
        (s) => String(s.ID) === String(this.permForm.target_user_id)
      );
      if (!staff) return;
      this.saving = true;
      try {
        const res = await axios.post('/api-digital/dept_schedule/api.php', {
          action: 'save_group_user',
          group_id: this.selectedGroupId,
          target_user_id: staff.ID,
          target_user_name: staff.FULLNAME,
          access_level: this.permForm.access_level,
          ...this.authPayload()
        });
        if (res.data?.status === 'success') {
          this.permForm.target_user_id = '';
          await this.fetchGroupUsers();
        } else {
          Swal.fire('ไม่สำเร็จ', res.data?.message || 'ไม่สามารถบันทึกสิทธิ์ได้', 'error');
        }
      } finally {
        this.saving = false;
      }
    },
    async updateGroupUserLevel(user, newLevel) {
      await axios.post('/api-digital/dept_schedule/api.php', {
        action: 'save_group_user',
        group_id: this.selectedGroupId,
        target_user_id: user.user_id,
        target_user_name: user.user_name,
        access_level: newLevel,
        ...this.authPayload()
      });
      await this.fetchGroupUsers();
    },
    async removeGroupUserPermission(user) {
      await axios.post('/api-digital/dept_schedule/api.php', {
        action: 'remove_group_user',
        group_id: this.selectedGroupId,
        id: user.id,
        ...this.authPayload()
      });
      await this.fetchGroupUsers();
    },
    openDutyMemoModal() {
      const g = this.selectedGroup;
      if (!g) return;
      const now = new Date();
      const yyyy = now.getFullYear();
      const mm = String(now.getMonth() + 1).padStart(2, '0');
      const dd = String(now.getDate()).padStart(2, '0');
      const bookPrefix = g.book_num
        ? g.book_num.endsWith('/')
          ? g.book_num
          : `${g.book_num}/`
        : 'อจ.0033/';
      this.dutyMemoForm = {
        agency: `${g.department_name} โรงพยาบาลชานุมาน`,
        docNo: bookPrefix,
        docDate: `${yyyy}-${mm}-${dd}`,
        subject: `ขออนุมัติปฏิบัติงานนอกเวลาราชการ (${g.department_name})`,
        reason: `ด้วย${g.department_name} มีความจำเป็นต้องจัดเจ้าหน้าที่ขึ้นปฏิบัติงานนอกเวลาราชการ เพื่อดูแลให้บริการผู้ป่วยและงานราชการได้อย่างต่อเนื่องและมีประสิทธิภาพ`,
        leaderName: g.leader_name || '',
        leaderPos: this.getNormalizedLeaderPos(g),
        leaderRole: this.getDefaultLeaderRole(g),
        onlyScheduled: true
      };
      this.showDutyMemoModal = true;
    },
    formatThaiMemoDate(dateStr) {
      if (!dateStr) return '-';
      const parts = String(dateStr).split('-');
      if (parts.length !== 3) return dateStr;
      const y = parseInt(parts[0], 10) + 543;
      const m = parseInt(parts[1], 10);
      const d = parseInt(parts[2], 10);
      return `${d} ${this.months[m - 1] || ''} ${y}`;
    },
    printDutyMemo() {
      this.setPrintPageRule('@page { size: A4 portrait; margin: 0; }');
      document.body.classList.add('printing-duty-memo');
      const cleanup = () => {
        document.body.classList.remove('printing-duty-memo');
        this.setPrintPageRule('@page { size: A4 landscape; margin: 10mm 14mm; }');
        window.removeEventListener('afterprint', cleanup);
      };
      window.addEventListener('afterprint', cleanup);
      this.$nextTick(() => {
        window.print();
        setTimeout(cleanup, 1500);
      });
    },
    openEvidenceModal(type = 'request') {
      const g = this.selectedGroup;
      if (!g) return;
      const savedMode = localStorage.getItem(`dept_ot_count_mode_${g.id}`);
      const hasCustomNonOtShift = (g.shift_types || []).some(
        (st) => st.is_ot === false && String(st.code || '').trim() !== 'X'
      );
      const defaultMode = savedMode || (hasCustomNonOtShift ? 'all' : 'holidays');
      const savedEvTimeMode = localStorage.getItem(`dept_ev_time_mode_${g.id}`);
      const hasStandbyShifts = (g.shift_types || []).some((st) => ['1', '2s'].includes(String(st.code || '').trim()));
      const defaultTimeMode = ['single', 'shifts3'].includes(savedEvTimeMode)
        ? savedEvTimeMode
        : hasStandbyShifts
          ? 'shifts3'
          : 'single';
      this.evidenceForm = {
        type,
        countMode: defaultMode,
        shiftFilters: [],
        isDouble: false,
        leaderName: g.leader_name || '',
        leaderPos: this.getNormalizedLeaderPos(g),
        leaderRole: this.getDefaultLeaderRole(g),
        memberId: '',
        timeMode: defaultTimeMode,
        splitShiftLines: true,
        workdayTime: '16.00 - 20.00 น.',
        holidayTime: '08.00 - 16.00 น.',
        morningTime: '08.00 - 16.00 น.',
        afternoonTime: '16.00 - 24.00 น.',
        nightTime: '24.00 - 08.00 น.',
        workResultText: '-ปฏิบัติงานนอกเวลาราชการตามที่ได้รับมอบหมาย'
      };
      this.showEvidenceModal = true;
    },
    setEvidenceTimeMode(mode) {
      this.evidenceForm.timeMode = mode;
      const g = this.selectedGroup;
      if (g) {
        localStorage.setItem(`dept_ev_time_mode_${g.id}`, mode);
      }
    },
    toggleEvidenceShift(code) {
      const current = Array.isArray(this.evidenceForm.shiftFilters) ? [...this.evidenceForm.shiftFilters] : [];
      const idx = current.indexOf(code);
      if (idx >= 0) current.splice(idx, 1);
      else current.push(code);
      this.evidenceForm.shiftFilters = current;
    },
    printEvidenceDoc() {
      const isPortrait = this.evidenceForm.type === 'performance';
      this.setPrintPageRule(isPortrait ? '@page { size: A4 portrait; margin: 10mm 14mm; }' : '@page { size: A4 landscape; margin: 8mm 10mm; }');
      document.body.classList.add('printing-ot-report');
      const cleanup = () => {
        document.body.classList.remove('printing-ot-report');
        this.setPrintPageRule('@page { size: A4 landscape; margin: 10mm 14mm; }');
        window.removeEventListener('afterprint', cleanup);
      };
      window.addEventListener('afterprint', cleanup);
      this.$nextTick(() => {
        window.print();
        setTimeout(cleanup, 1500);
      });
    },
    openOtReportModal(shiftInput = []) {
      const g = this.selectedGroup;
      if (!g) return;
      const savedRateKey = `dept_ot_default_rate_${g.id}`;
      const savedDefault = Number(localStorage.getItem(savedRateKey)) || 240;
      let savedMap = {};
      try {
        savedMap = JSON.parse(localStorage.getItem(`dept_ot_rates_${g.id}`) || '{}') || {};
      } catch {
        savedMap = {};
      }
      const nextRates = {};
      for (const m of this.members) {
        nextRates[m.id] = savedMap[m.id] !== undefined ? Number(savedMap[m.id]) : savedDefault;
      }
      this.otRatesByMember = nextRates;
      let savedShiftMap = {};
      try {
        savedShiftMap = JSON.parse(localStorage.getItem(`dept_ot_shift_rates_${g.id}`) || '{}') || {};
      } catch {
        savedShiftMap = {};
      }
      const nextShiftRates = {};
      let hasGroupShiftRate = false;
      for (const st of this.otEligibleShifts) {
        if (st.ot_rate !== null && !Number.isNaN(st.ot_rate)) {
          hasGroupShiftRate = true;
        }
        nextShiftRates[st.code] =
          savedShiftMap[st.code] !== undefined
            ? Number(savedShiftMap[st.code])
            : st.ot_rate !== null && !Number.isNaN(st.ot_rate)
              ? st.ot_rate
              : savedDefault;
      }
      this.otRatesByShift = nextShiftRates;
      const hasDbDayTypeRate = this.members.some(
        (m) =>
          (m.ot_rate_workday !== null && m.ot_rate_workday !== undefined && m.ot_rate_workday !== '') ||
          (m.ot_rate_holiday !== null && m.ot_rate_holiday !== undefined && m.ot_rate_holiday !== '')
      );
      const savedRateMode = localStorage.getItem(`dept_ot_rate_mode_${g.id}`);
      const allowedModes = ['member', 'shift', 'daytype'];
      const rateMode = allowedModes.includes(savedRateMode)
        ? savedRateMode
        : hasGroupShiftRate
          ? 'shift'
          : hasDbDayTypeRate
            ? 'daytype'
            : 'member';
      const savedMode = localStorage.getItem(`dept_ot_count_mode_${g.id}`);
      const hasCustomNonOtShift = (g.shift_types || []).some(
        (st) => st.is_ot === false && String(st.code || '').trim() !== 'X'
      );
      const defaultMode = savedMode || (hasCustomNonOtShift ? 'all' : 'holidays');
      let initialFilters = [];
      if (Array.isArray(shiftInput)) {
        initialFilters = shiftInput.map((c) => String(c || '').trim()).filter(Boolean);
      } else if (typeof shiftInput === 'string' && shiftInput.trim()) {
        initialFilters = [shiftInput.trim()];
      }
      const isHand1 = initialFilters.some((c) => c === '1' || c.startsWith('1')) && !initialFilters.some((c) => c.startsWith('2'));
      const isHand2 = initialFilters.some((c) => c === '2' || c.startsWith('2')) && !initialFilters.some((c) => c.startsWith('1'));
      const savedLayoutMode = localStorage.getItem(`dept_ot_layout_mode_${g.id}`);
      let layoutMode = ['standard', 'shifts3', 'transport5'].includes(savedLayoutMode) ? savedLayoutMode : 'standard';
      let subtitle = localStorage.getItem(`dept_ot_subtitle_${g.id}`) || '';
      let effectiveCountMode = defaultMode;
      let effectiveRateMode = rateMode;
      if (isHand1) {
        layoutMode = 'shifts3';
        effectiveCountMode = 'all';
        subtitle = '(ค่าประกันเวรReferมือ1)';
        if (hasGroupShiftRate) effectiveRateMode = 'shift';
      } else if (isHand2) {
        layoutMode = 'shifts3';
        effectiveCountMode = 'all';
        subtitle = '(ประกันเวรReferมือ2)';
        if (hasGroupShiftRate) effectiveRateMode = 'shift';
      }
      try {
        this.transport5Data =
          JSON.parse(localStorage.getItem(`dept_ot_transport5_${g.id}_${this.selectedYear}_${this.selectedMonth}`) || '{}') || {};
      } catch {
        this.transport5Data = {};
      }
      let savedFooterMeta = {};
      try {
        savedFooterMeta = JSON.parse(localStorage.getItem(`dept_ot_footer_meta_${g.id}`) || '{}') || {};
      } catch {
        savedFooterMeta = {};
      }
      let rawLeaderPos = g.leader_position || '';
      if (rawLeaderPos.includes('รักษาการในตำแหน่งผู้อำนวยการ')) {
        rawLeaderPos = 'นายแพทย์ชำนาญการ รักษาการในตำแหน่ง';
      }
      const defaultLeaderRole = `หัวหน้า${g.main_department_name || g.department_name || ''}`;
      const defaultShifts3Note =
        'ช   ปฏิบัติเวร Refer เวรเช้า 08.00 - 16.00 น.\nบ   ปฏิบัติเวร Refer เวรบ่าย 16.00 - 24.00 น.\nด   ปฏิบัติเวร Refer เวรดึก 24.00 - 08.00 น.';
      this.otForm = {
        layoutMode,
        customSubtitle: subtitle,
        onlyActiveInShifts3: true,
        expandShiftPeriods: true,
        countMode: effectiveCountMode,
        shiftFilters: initialFilters,
        rateMode: effectiveRateMode,
        defaultRate: savedDefault,
        isDouble: false,
        leaderName: savedFooterMeta.leaderName !== undefined ? savedFooterMeta.leaderName : g.leader_name || '',
        leaderPos: savedFooterMeta.leaderPos !== undefined ? savedFooterMeta.leaderPos : rawLeaderPos,
        leaderRole: savedFooterMeta.leaderRole !== undefined ? savedFooterMeta.leaderRole : defaultLeaderRole,
        payerName: savedFooterMeta.payerName !== undefined ? savedFooterMeta.payerName : 'นายปาราเมศ  แย้มงาม',
        payerPos: savedFooterMeta.payerPos !== undefined ? savedFooterMeta.payerPos : 'เจ้าพนักงานธุรการชำนาญงาน',
        footerNote:
          savedFooterMeta.footerNote !== undefined
            ? savedFooterMeta.footerNote
            : layoutMode === 'shifts3'
              ? defaultShifts3Note
              : ''
      };
      this.loadShifts3Overrides();
      this.showOtReportModal = true;
    },
    getShifts3StorageKey() {
      const g = this.selectedGroup;
      if (!g) return '';
      const fk =
        (Array.isArray(this.otForm.shiftFilters) ? this.otForm.shiftFilters : [])
          .slice()
          .sort()
          .join('_') || 'all';
      return `dept_ot_shifts3_ovr_${g.id}_${this.selectedYear}_${this.selectedMonth}_${fk}`;
    },
    loadShifts3Overrides() {
      const key = this.getShifts3StorageKey();
      if (!key) {
        this.shifts3Overrides = {};
        return;
      }
      try {
        this.shifts3Overrides = JSON.parse(localStorage.getItem(key) || '{}') || {};
      } catch {
        this.shifts3Overrides = {};
      }
    },
    toggleShifts3Cell(row, day) {
      if (this.otForm.layoutMode !== 'shifts3') return;
      const cellKey = `${row.member.id}_${row.periodLabel}_${day}`;
      const isCurrentlyOn = Boolean(row.marks[day]);
      const nextVal = isCurrentlyOn ? '0' : '1';
      this.shifts3Overrides = { ...this.shifts3Overrides, [cellKey]: nextVal };
      const storageKey = this.getShifts3StorageKey();
      if (storageKey) {
        localStorage.setItem(storageKey, JSON.stringify(this.shifts3Overrides));
      }
    },
    resetShifts3Overrides() {
      this.shifts3Overrides = {};
      const storageKey = this.getShifts3StorageKey();
      if (storageKey) {
        localStorage.removeItem(storageKey);
      }
    },
    mapShiftToPeriod(code) {
      const c = String(code || '').trim();
      if (c.includes('บ') || c.toLowerCase().includes('s')) return 'บ';
      if (c.includes('ด')) return 'ด';
      return 'ช';
    },
    expandShiftToPeriods(code, isHoliday) {
      const c = String(code || '').trim();
      if (c.includes('บ')) return ['บ'];
      if (c.includes('ด')) return ['ด'];
      if (c.includes('ช')) return ['ช'];
      // Base standby/on-call codes (e.g. 1, 2, 2s):
      // Weekday -> บ, ด | Holiday/Weekend -> ช, บ, ด
      return isHoliday ? ['ช', 'บ', 'ด'] : ['บ', 'ด'];
    },
    setOtLayoutMode(mode) {
      this.otForm.layoutMode = mode;
      const g = this.selectedGroup;
      if (g) {
        localStorage.setItem(`dept_ot_layout_mode_${g.id}`, mode);
      }
      if (mode === 'shifts3' && this.otForm.countMode !== 'all') {
        this.otForm.countMode = 'all';
        this.onOtCountModeChange();
      }
    },
    saveOtSubtitle() {
      const g = this.selectedGroup;
      if (g) {
        localStorage.setItem(`dept_ot_subtitle_${g.id}`, this.otForm.customSubtitle || '');
      }
    },
    saveOtFooterMeta() {
      const g = this.selectedGroup;
      if (!g) return;
      const meta = {
        leaderName: this.otForm.leaderName || '',
        leaderPos: this.otForm.leaderPos || '',
        leaderRole: this.otForm.leaderRole || '',
        payerName: this.otForm.payerName || '',
        payerPos: this.otForm.payerPos || '',
        footerNote: this.otForm.footerNote || ''
      };
      localStorage.setItem(`dept_ot_footer_meta_${g.id}`, JSON.stringify(meta));
    },
    updateTransport5Cell(memberId, rate, day, value) {
      const key = `${memberId}_${rate}_${day}`;
      const clean = String(value || '').toUpperCase().trim();
      this.transport5Data = { ...this.transport5Data, [key]: clean };
      const g = this.selectedGroup;
      if (g) {
        localStorage.setItem(
          `dept_ot_transport5_${g.id}_${this.selectedYear}_${this.selectedMonth}`,
          JSON.stringify(this.transport5Data)
        );
      }
    },
    clearTransport5Data() {
      this.transport5Data = {};
      const g = this.selectedGroup;
      if (g) {
        localStorage.removeItem(`dept_ot_transport5_${g.id}_${this.selectedYear}_${this.selectedMonth}`);
      }
    },
    isShiftSelectedForOt(code) {
      return Array.isArray(this.otForm.shiftFilters) && this.otForm.shiftFilters.includes(code);
    },
    toggleOtShiftFilter(code) {
      const current = Array.isArray(this.otForm.shiftFilters) ? [...this.otForm.shiftFilters] : [];
      const idx = current.indexOf(code);
      if (idx >= 0) {
        current.splice(idx, 1);
      } else {
        current.push(code);
      }
      this.otForm.shiftFilters = current;
      this.loadShifts3Overrides();
    },
    setOtRateMode(mode) {
      this.otForm.rateMode = mode;
      const g = this.selectedGroup;
      if (g) {
        localStorage.setItem(`dept_ot_rate_mode_${g.id}`, mode);
      }
    },
    saveShiftOtRate(code) {
      const g = this.selectedGroup;
      if (!g) return;
      const val = Math.max(0, Number(this.otRatesByShift[code]) || 0);
      this.otRatesByShift[code] = val;
      localStorage.setItem(`dept_ot_shift_rates_${g.id}`, JSON.stringify(this.otRatesByShift));
    },
    openMemberRatesModal() {
      if (!this.selectedGroup) return;
      this.memberRateRows = this.members.map((m) => ({
        member_id: m.id,
        person_name: m.person_name,
        position_name: m.position_name || '',
        ot_rate_workday:
          m.ot_rate_workday !== null && m.ot_rate_workday !== undefined && m.ot_rate_workday !== ''
            ? Number(m.ot_rate_workday)
            : '',
        ot_rate_holiday:
          m.ot_rate_holiday !== null && m.ot_rate_holiday !== undefined && m.ot_rate_holiday !== ''
            ? Number(m.ot_rate_holiday)
            : '',
        ot_rate_special:
          m.ot_rate_special !== null && m.ot_rate_special !== undefined && m.ot_rate_special !== ''
            ? Number(m.ot_rate_special)
            : ''
      }));
      this.memberRateBulk = { workday: '', holiday: '', special: '' };
      this.showMemberRatesModal = true;
    },
    applyBulkMemberRates() {
      for (const row of this.memberRateRows) {
        if (this.memberRateBulk.workday !== '' && this.memberRateBulk.workday !== null) {
          row.ot_rate_workday = Number(this.memberRateBulk.workday);
        }
        if (this.memberRateBulk.holiday !== '' && this.memberRateBulk.holiday !== null) {
          row.ot_rate_holiday = Number(this.memberRateBulk.holiday);
        }
        if (this.memberRateBulk.special !== '' && this.memberRateBulk.special !== null) {
          row.ot_rate_special = Number(this.memberRateBulk.special);
        }
      }
    },
    async saveAllMemberOtRates() {
      if (!this.selectedGroup) return;
      this.savingMemberRates = true;
      try {
        const res = await axios.post('/api-digital/dept_schedule/api.php?action=save_member_ot_rates', {
          group_id: this.selectedGroup.id,
          rates: this.memberRateRows.map((r) => ({
            member_id: r.member_id,
            ot_rate_workday: r.ot_rate_workday === '' || r.ot_rate_workday === null ? null : Number(r.ot_rate_workday),
            ot_rate_holiday: r.ot_rate_holiday === '' || r.ot_rate_holiday === null ? null : Number(r.ot_rate_holiday),
            ot_rate_special: r.ot_rate_special === '' || r.ot_rate_special === null ? null : Number(r.ot_rate_special)
          })),
          ...this.authPayload()
        });
        if (res.data?.status === 'success') {
          this.showMemberRatesModal = false;
          await this.fetchSchedule();
          Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: 'บันทึกเรท OT พนักงานลงฐานข้อมูลแล้ว',
            showConfirmButton: false,
            timer: 1800
          });
        } else {
          Swal.fire('ไม่สำเร็จ', res.data?.message || 'บันทึกไม่สำเร็จ', 'error');
        }
      } catch (e) {
        console.error(e);
        Swal.fire('ข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
      } finally {
        this.savingMemberRates = false;
      }
    },
    onOtCountModeChange() {
      const g = this.selectedGroup;
      if (g) {
        localStorage.setItem(`dept_ot_count_mode_${g.id}`, this.otForm.countMode);
      }
    },
    applyDefaultOtRate() {
      const g = this.selectedGroup;
      const rate = Math.max(0, Number(this.otForm.defaultRate) || 0);
      if (g) {
        localStorage.setItem(`dept_ot_default_rate_${g.id}`, String(rate));
      }
      const updated = {};
      for (const m of this.members) {
        updated[m.id] = rate;
      }
      this.otRatesByMember = updated;
      if (g) {
        localStorage.setItem(`dept_ot_rates_${g.id}`, JSON.stringify(updated));
      }
    },
    saveMemberOtRate(memberId) {
      const g = this.selectedGroup;
      if (!g) return;
      this.otRatesByMember[memberId] = Math.max(0, Number(this.otRatesByMember[memberId]) || 0);
      localStorage.setItem(`dept_ot_rates_${g.id}`, JSON.stringify(this.otRatesByMember));
    },
    thaiBahtText(amount) {
      const num = Number(amount) || 0;
      if (num === 0) return 'ศูนย์บาทถ้วน';
      const txtNumArr = ['ศูนย์', 'หนึ่ง', 'สอง', 'สาม', 'สี่', 'ห้า', 'หก', 'เจ็ด', 'แปด', 'เก้า'];
      const txtDigitArr = ['', 'สิบ', 'ร้อย', 'พัน', 'หมื่น', 'แสน', 'ล้าน'];
      const nStr = String(Math.floor(num));
      let bahtText = '';
      const len = nStr.length;
      for (let i = 0; i < len; i++) {
        const n = parseInt(nStr[i], 10);
        const pos = len - i - 1;
        if (n !== 0) {
          if (pos % 6 === 1 && n === 1) {
            bahtText += 'สิบ';
          } else if (pos % 6 === 1 && n === 2) {
            bahtText += 'ยี่สิบ';
          } else if (pos % 6 === 0 && n === 1 && i > 0 && nStr[i - 1] !== '0') {
            bahtText += 'เอ็ด';
          } else {
            bahtText += txtNumArr[n] + txtDigitArr[pos % 6];
          }
        }
        if (pos > 0 && pos % 6 === 0) {
          bahtText += 'ล้าน';
        }
      }
      return bahtText + 'บาทถ้วน';
    },
    printOtReport() {
      this.setPrintPageRule('@page { size: A4 landscape; margin: 0; }');
      document.body.classList.add('printing-ot-report');
      const cleanup = () => {
        document.body.classList.remove('printing-ot-report');
        this.setPrintPageRule('@page { size: A4 landscape; margin: 10mm 14mm; }');
        window.removeEventListener('afterprint', cleanup);
      };
      window.addEventListener('afterprint', cleanup);
      this.$nextTick(() => {
        window.print();
        setTimeout(cleanup, 1500);
      });
    }
  }
};
</script>

<style scoped>
@font-face {
  font-family: 'TH Sarabun New';
  src: url('/fonts/THSarabun.ttf') format('truetype');
  font-weight: normal;
  font-style: normal;
}
@font-face {
  font-family: 'TH Sarabun New';
  src: url('/fonts/THSarabun%20Bold.ttf') format('truetype');
  font-weight: bold;
  font-style: normal;
}
.header-icon-box {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: linear-gradient(135deg, #ede9fe, #ddd6fe);
  color: #6d28d9;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 1.3rem;
}

.empty-icon {
  width: 72px;
  height: 72px;
  border-radius: 50%;
  background: #eff6ff;
  display: flex;
  align-items: center;
  justify-content: center;
}

.oncall-banner {
  background: linear-gradient(90deg, #f0fdf4, #ffffff);
  border-left: 4px solid #16a34a !important;
}

.oncall-chip {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 999px;
  padding: 0.25rem 0.75rem 0.25rem 0.35rem;
  font-size: 0.85rem;
}

.shift-badge,
.duty-pill {
  display: inline-block;
  color: #ffffff;
  font-weight: 700;
  font-size: 0.75rem;
  padding: 0.2rem 0.45rem;
  border-radius: 6px;
  min-width: 26px;
  text-align: center;
}

.duty-pill-mini {
  font-size: 0.65rem;
  padding: 1px 4px;
  min-width: 22px;
  line-height: 1.15;
  border-radius: 4px;
}

.legend-dot {
  width: 10px;
  height: 10px;
  border-radius: 3px;
  display: inline-block;
}

.schedule-table thead th {
  background-color: #f8fafc;
  font-size: 0.78rem;
  border-color: #e2e8f0;
}

.sticky-col {
  position: sticky;
  left: 0;
  background-color: #ffffff !important;
  z-index: 2;
  border-right: 2px solid #e2e8f0 !important;
}

.day-header,
.day-cell {
  min-width: 38px;
  padding: 0.35rem 0.2rem !important;
}

.day-cell:hover {
  background-color: #f1f5f9 !important;
}

.is-today-col {
  background-color: #eef2ff !important;
}

.is-weekend-col {
  background-color: #e2e8f0 !important;
}

th.is-weekend-col {
  background-color: #e2e8f0 !important;
  color: #0f172a !important;
}

.total-col {
  min-width: 54px;
  background-color: #fcfcfd;
}

.staff-option:hover {
  background-color: #f8fafc;
}

.modal-backdrop {
  background-color: rgba(0, 0, 0, 0.45);
}

.ot-report-paper {
  font-family: 'TH Sarabun New', 'Sarabun', sans-serif;
  color: #000;
}

.ot-paper-table {
  font-size: 12pt;
  border-color: #000 !important;
}

.ot-paper-table th,
.ot-paper-table td {
  border-color: #000 !important;
  padding: 2px 3px !important;
  color: #000 !important;
}

.ot-holiday-col {
  background-color: #e2e8f0 !important;
  -webkit-print-color-adjust: exact;
  print-color-adjust: exact;
}

.ot-rate-input {
  width: 52px;
  display: inline-block;
  font-size: 11pt;
}

.ot-rate-print {
  display: none;
}

.ot-cell-input {
  width: 100%;
  min-width: 18px;
  border: none;
  background: transparent;
  font-size: 10.5pt;
  padding: 0;
  outline: none;
  color: #000;
}

.ot-cell-input:focus {
  background: #fef9c3;
}

.ot-shifts3-cell {
  cursor: pointer;
  user-select: none;
}

@media screen {
  .ot-shifts3-cell:hover {
    background-color: #fef08a !important;
  }
}

@media print {
  .print-hide {
    display: none !important;
  }

  .dept-schedule-page {
    padding: 0 10mm !important;
    margin: 0 !important;
    max-width: 100% !important;
    box-sizing: border-box !important;
  }

  .print-sheet {
    box-shadow: none !important;
    border-radius: 0 !important;
    overflow: visible !important;
  }

  .print-table-wrap {
    overflow: visible !important;
  }

  .schedule-table {
    width: 100% !important;
    font-size: 9pt !important;
    border-color: #000 !important;
  }

  .schedule-table th,
  .schedule-table td {
    border-color: #000 !important;
    padding: 2px 3px !important;
    color: #000 !important;
  }

  .schedule-table thead th,
  .schedule-table thead th * {
    font-weight: 700 !important;
  }

  .schedule-table tbody td,
  .schedule-table tbody td * {
    font-weight: 400 !important;
  }

  .sticky-col {
    position: static !important;
    min-width: 145px !important;
    border-right: 1px solid #000 !important;
    padding-left: 6px !important;
  }

  .day-header,
  .day-cell {
    min-width: 19px !important;
    width: 21px !important;
    padding: 2px 1px !important;
  }

  .day-name {
    font-size: 7pt !important;
  }

  .is-weekend-col {
    background-color: #e2e8f0 !important;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  th.is-weekend-col {
    background-color: #e2e8f0 !important;
    color: #000 !important;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .is-today-col {
    background-color: transparent !important;
  }

  .duty-pill {
    background-color: transparent !important;
    color: #000 !important;
    font-weight: 400 !important;
    font-size: 9pt !important;
    padding: 0 !important;
    min-width: auto !important;
  }

  .total-col {
    min-width: 30px !important;
    color: #000 !important;
    background-color: transparent !important;
  }
}
</style>

<style>
@media print {
  body.printing-duty-memo header,
  body.printing-duty-memo nav,
  body.printing-duty-memo .navbar,
  body.printing-duty-memo footer,
  body.printing-duty-memo .dept-schedule-page > *:not(.duty-memo-modal-root),
  body.printing-duty-memo .modal-backdrop,
  body.printing-duty-memo .duty-memo-sidebar,
  body.printing-duty-memo .modal-header,
  body.printing-duty-memo .modal-footer {
    display: none !important;
  }

  body.printing-duty-memo .dept-schedule-page {
    padding: 0 !important;
    margin: 0 !important;
  }

  body.printing-duty-memo .duty-memo-modal-root {
    position: absolute !important;
    top: 0 !important;
    left: 0 !important;
    right: 0 !important;
    width: 100% !important;
    height: auto !important;
    margin: 0 !important;
    padding: 0 !important;
    overflow: visible !important;
  }

  body.printing-duty-memo .duty-memo-modal-root .modal-dialog,
  body.printing-duty-memo .duty-memo-modal-root .modal-content,
  body.printing-duty-memo .duty-memo-modal-root .modal-body,
  body.printing-duty-memo .duty-memo-modal-root .row,
  body.printing-duty-memo .duty-memo-col {
    position: static !important;
    display: block !important;
    width: 100% !important;
    max-width: 100% !important;
    height: auto !important;
    max-height: none !important;
    margin: 0 !important;
    padding: 0 !important;
    border: none !important;
    box-shadow: none !important;
    background: #fff !important;
    overflow: visible !important;
  }

  body.printing-duty-memo .duty-memo-paper {
    width: 100% !important;
    box-sizing: border-box !important;
    padding: 2.3cm 2cm 2cm 3cm !important;
    margin: 0 !important;
    box-shadow: none !important;
    border-radius: 0 !important;
  }

  body.printing-ot-report header,
  body.printing-ot-report nav,
  body.printing-ot-report .navbar,
  body.printing-ot-report footer,
  body.printing-ot-report .dept-schedule-page > *:not(.ot-report-modal-root),
  body.printing-ot-report .modal-backdrop,
  body.printing-ot-report .ot-report-controls,
  body.printing-ot-report .modal-header,
  body.printing-ot-report .modal-footer {
    display: none !important;
  }

  body.printing-ot-report .dept-schedule-page {
    padding: 0 !important;
    margin: 0 !important;
  }

  body.printing-ot-report .ot-report-modal-root {
    position: absolute !important;
    top: 0 !important;
    left: 0 !important;
    right: 0 !important;
    width: 100% !important;
    height: auto !important;
    margin: 0 !important;
    padding: 0 !important;
    overflow: visible !important;
  }

  body.printing-ot-report .ot-report-modal-root .modal-dialog,
  body.printing-ot-report .ot-report-modal-root .modal-content,
  body.printing-ot-report .ot-report-modal-root .modal-body,
  body.printing-ot-report .ot-report-modal-root .table-responsive {
    position: static !important;
    display: block !important;
    width: 100% !important;
    max-width: 100% !important;
    height: auto !important;
    max-height: none !important;
    margin: 0 !important;
    padding: 0 !important;
    border: none !important;
    box-shadow: none !important;
    background: #fff !important;
    overflow: visible !important;
  }

  body.printing-ot-report .ot-report-paper {
    width: 297mm !important;
    max-width: 297mm !important;
    box-sizing: border-box !important;
    padding: 8mm 10mm 6mm 10mm !important;
    margin: 0 auto !important;
    box-shadow: none !important;
    border-radius: 0 !important;
  }

  body.printing-ot-report .ot-report-paper .ot-paper-header {
    margin-bottom: 4px !important;
  }

  body.printing-ot-report .ot-report-paper .ot-paper-table {
    width: 100% !important;
    font-size: 9.5pt !important;
    margin-bottom: 3px !important;
  }

  body.printing-ot-report .ot-report-paper .ot-paper-table th,
  body.printing-ot-report .ot-report-paper .ot-paper-table td {
    padding: 0.5px 2px !important;
    line-height: 1.02 !important;
  }

  body.printing-ot-report .ot-report-paper .ot-paper-footer,
  body.printing-ot-report .ot-report-paper .ot-paper-footer .row {
    font-size: 11.5pt !important;
    line-height: 1.14 !important;
  }

  body.printing-ot-report .ot-rate-input {
    display: none !important;
  }

  body.printing-ot-report .ot-rate-print {
    display: inline !important;
  }

  .page-break-after-sheet {
    page-break-after: always !important;
    break-after: page !important;
  }
}
</style>
