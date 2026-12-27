<template>
  <div v-if="hasAccess" class="container-fluid p-0 vh-100 d-flex flex-column flex-md-row overflow-hidden bg-light">
    <aside
      class="d-none d-md-flex flex-column p-3 bg-white border-end shadow-sm"
      style="width: 280px"
    >
      <div class="d-flex align-items-center mb-3 mb-md-0 me-md-auto link-dark text-decoration-none">
        <img src="/src/assets/digital-logo.png" alt="Logo" width="40" height="40" class="me-2" />
        <div>
          <div class="fs-6 fw-bold text-purple">กลุ่มงานสุขภาพดิจิทัล</div>
          <div class="small text-muted" style="font-size: 0.75rem">โรงพยาบาลชานุมาน</div>
        </div>
      </div>
      <div class="mt-3 d-grid gap-2">
        <button class="btn btn-warning btn-sm ms-1 fw-bold shadow-sm" @click="processTime">
          <i class="bi bi-gear-fill"></i> ประมวลผลเวลาเข้า-ออก
        </button>
        <button
          class="btn btn-light text-purple btn-sm ms-1 shadow-sm fw-bold border"
          @click="openScanModal"
          title="เพิ่มเวลาที่ลืมลง"
        >
          <i class="bi bi-clock-history"></i> !
        </button>
        <button
          class="btn btn-info btn-sm ms-1 shadow-sm fw-bold border text-white"
          @click="openCheckTimeModal"
          title="ตรวจสอบเวลา"
        >
          <i class="bi bi-search"> ตรวจสอบเวลา</i>
        </button>
        <button
          class="btn btn-primary btn-sm ms-1 shadow-sm fw-bold border text-white"
          @click="openWorkingDaysModal"
          title="จัดการวันทำการ"
        >
          <i class="bi bi-calendar-check"> วันทำการ</i>
        </button>
      </div>
      <hr />

      <ul class="nav nav-pills flex-column">
        <li class="nav-item">
          <a
            href="#"
            class="nav-link"
            :class="currentTab === 'card' ? 'active bg-purple text-white' : 'link-dark'"
            @click.prevent="switchTab('card')"
          >
            <i class="bi bi-card-checklist me-2"></i> ตารางเวรห้องบัตร
          </a>
        </li>
        <li class="nav-item">
          <a
            href="#"
            class="nav-link"
            :class="currentTab === 'claim' ? 'active bg-purple text-white' : 'link-dark'"
            @click.prevent="switchTab('claim')"
          >
            <i class="bi bi-shield-plus me-2"></i> ตารางเวรเบิกเครม
          </a>
        </li>
        <li class="nav-item">
          <a
            href="#"
            class="nav-link"
            :class="currentTab === 'it' ? 'active bg-purple text-white' : 'link-dark'"
            @click.prevent="switchTab('it')"
          >
            <i class="bi bi-pc-display me-2"></i> ตารางเวร IT
          </a>
        </li>
        <li class="nav-item">
          <a
            href="#"
            class="nav-link"
            :class="currentTab === 'leave' ? 'active bg-purple text-white' : 'link-dark'"
            @click.prevent="switchTab('leave')"
          >
            <i class="bi bi-person-dash-fill me-2"></i> ปฏิทินวันลา/ไปราชการ
          </a>
        </li>
      </ul>
      <hr />

      <div class="contacts-section mt-2">
        <h6
          class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-2 mb-1 text-muted text-uppercase"
        >
          <span>เบอร์โทรติดต่อ ({{ currentTabName }})</span>
        </h6>
        <div
          class="list-group list-group-flush small overflow-auto custom-scrollbar"
          style="max-height: 200px"
        >
          <div
            v-for="(contact, idx) in contacts"
            :key="idx"
            class="list-group-item d-flex justify-content-between align-items-center px-2"
          >
            <span class="text-truncate" style="max-width: 140px" :title="contact.name">{{
              contact.name
            }}</span>
            <span class="text-muted">{{ contact.phone }}</span>
          </div>
          <div v-if="contacts.length === 0" class="text-center text-muted py-2">
            - ไม่มีข้อมูล -
          </div>
        </div>
      </div>
    </aside>

    <main class="flex-grow-1 d-flex flex-column h-100 overflow-hidden">
      <header
        class="p-3 bg-white border-bottom d-flex justify-content-between align-items-center shadow-sm z-index-1"
      >
        <div>
          <h1 class="h4 mb-0 text-purple fw-bold">
            <span v-if="currentTab === 'it'">ตารางเวร IT Support</span>
            <span v-else-if="currentTab === 'claim'">ตารางเวรงานประกัน/เบิกเครม</span>
            <span v-else-if="currentTab === 'leave'">ตารางวันลา/ไปราชการ</span>
            <span v-else>ตารางเวรห้องบัตร (OPD Card)</span>
          </h1>
          <small class="text-muted d-none d-sm-block"
            >วิสัยทัศน์ : โรงพยาบาลชุมชน คุณภาพชั้นนำ แห่งลุ่มน้ำโขง</small
          >
        </div>
        <div class="btn-group">
          <button
            class="btn btn-success btn-sm fw-bold border"
            @click="openNotifyModal"
            title="ตั้งค่าและส่งแจ้งเตือนเวรห้องบัตร & การลาเข้า LINE (MOPH Notify)"
          >
            <i class="bi bi-bell-fill me-1"></i> แจ้งเตือน LINE
          </button>
          <button
            v-if="currentTab !== 'leave'"
            class="btn btn-outline-danger btn-sm fw-bold border"
            @click="$router.push('/ot-report-summary')"
            title="พิมพ์หน้าสรุปทุกแผนก"
          >
            <i class="bi bi-file-earmark-pdf"></i> สรุป OT รวม
          </button>
          <button
            v-if="currentTab === 'it'"
            class="btn btn-outline-success btn-sm fw-bold border"
            @click="$router.push('/ot-report-it')"
          >
            <i class="bi bi-printer"></i> รายงาน OT
          </button>
          <button
            v-if="currentTab === 'claim'"
            class="btn btn-outline-success btn-sm fw-bold border"
            @click="$router.push('/ot-report-claim')"
          >
            <i class="bi bi-printer"></i> รายงาน OT
          </button>
          <button
            v-if="currentTab === 'card'"
            class="btn btn-outline-success btn-sm fw-bold border"
            @click="$router.push('/ot-report-opdcard')"
          >
            <i class="bi bi-printer"></i> รายงาน OT
          </button>

          <button
            v-if="currentTab !== 'leave'"
            type="button"
            class="btn btn-info btn-sm text-white fw-bold border"
            @click="openEmployeesModal"
            title="จัดการพนักงานและเรท OT"
          >
            <i class="bi bi-person-lines-fill me-1"></i> จัดการพนักงาน
          </button>
          <button
            @click="$router.push('/home-backoffice')"
            class="btn btn-light btn-sm fw-bold border text-secondary shadow-sm"
          >
            <i class="bi bi-house-fill me-1"></i> กลับหน้าเมนู
          </button>
        </div>
      </header>

      <div class="p-3 flex-grow-1 overflow-auto bg-light">
        <div v-if="currentTab === 'leave'" class="h-100">
          <LeaveCalendar />
        </div>
        <div v-else class="card shadow-sm border-0 h-100">
          <div class="card-body d-flex flex-column p-0">
            <div
              class="p-3 d-flex flex-column flex-md-row justify-content-between align-items-center gap-3"
            >
              <div class="btn-group shadow-sm">
                <button class="btn btn-outline-secondary" @click="changeMonth(-1)">
                  <i class="bi bi-chevron-left"></i>
                </button>
                <button
                  class="btn btn-white border px-4 fw-bold text-purple"
                  style="min-width: 200px"
                  disabled
                >
                  {{ months[selectedMonth - 1] }} {{ currentYear }}
                </button>
                <button class="btn btn-outline-secondary" @click="changeMonth(1)">
                  <i class="bi bi-chevron-right"></i>
                </button>
              </div>

              <div class="d-flex flex-wrap align-items-center gap-2">
                <button
                  v-if="currentTab === 'card'"
                  type="button"
                  class="btn btn-sm btn-purple text-white rounded-pill px-3 fw-semibold shadow-sm"
                  @click="openAutoScheduleModal"
                  title="วิเคราะห์ประวัติเวรห้องบัตรย้อนหลัง 3 เดือน และจัดตารางเวรล่วงหน้าอัตโนมัติ (จัดชุด ศ.-ส.-อา. ให้คนเดียวกัน)"
                >
                  <i class="bi bi-magic me-1"></i> จัดเวรอัตโนมัติ
                </button>

                <button
                  v-if="currentTab === 'card' || currentTab === 'it'"
                  type="button"
                  class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold"
                  @click="copyOpdToIt"
                  :disabled="copyingToIt"
                  :title="currentTab === 'card' ? 'คัดลอกตารางเวรเดือนนี้ไปยังตารางเวร IT' : 'คัดลอกตารางเวรเดือนนี้มาจากตารางเวรห้องบัตร'"
                >
                  <span v-if="copyingToIt" class="spinner-border spinner-border-sm me-1"></span>
                  <i v-else class="bi bi-copy me-1"></i>
                  {{ currentTab === 'card' ? 'คัดลอกไป IT' : 'คัดลอกมาจากห้องบัตร' }}
                </button>

                <button
                  type="button"
                  class="btn btn-sm rounded-pill px-3 fw-semibold"
                  :class="isMatrixLocked ? 'btn-warning text-dark shadow-sm' : 'btn-outline-secondary'"
                  @click="toggleMatrixLock"
                  :title="isMatrixLocked ? 'ปลดล็อกเพื่อแก้ไขตารางเวร' : 'ล็อกตารางเวรป้องกันการแก้ไขโดยไม่ตั้งใจ'"
                >
                  <i class="bi me-1" :class="isMatrixLocked ? 'bi-unlock-fill' : 'bi-lock-fill'"></i>
                  {{ isMatrixLocked ? 'ปลดล็อกแก้ไข' : 'ล็อกตาราง' }}
                </button>

                <div class="btn-group btn-group-sm" role="group">
                  <button
                    type="button"
                    class="btn fw-semibold"
                    :class="viewStyle === 'matrix' ? 'btn-purple text-white' : 'btn-outline-secondary'"
                    @click="viewStyle = 'matrix'"
                  >
                    <i class="bi bi-grid-3x3-gap-fill me-1"></i> ตารางคลิกเวร
                  </button>
                  <button
                    type="button"
                    class="btn fw-semibold"
                    :class="viewStyle === 'calendar' ? 'btn-purple text-white' : 'btn-outline-secondary'"
                    @click="viewStyle = 'calendar'"
                  >
                    <i class="bi bi-calendar3 me-1"></i> ปฏิทิน
                  </button>
                </div>

                <div class="d-flex align-items-center bg-light px-2 py-1 rounded border">
                  <label class="me-2 small text-muted text-nowrap">ไปยังเดือน:</label>
                  <select
                    class="form-select form-select-sm border-0 bg-transparent"
                    v-model="selectedMonth"
                    @change="handleMonthSelectChange"
                    style="width: auto; cursor: pointer"
                  >
                    <option v-for="(m, i) in months" :key="i" :value="i + 1">{{ m }}</option>
                  </select>
                </div>
              </div>
            </div>

            <!-- Matrix Click-to-Assign View (เหมือนตารางเวรกลุ่มงาน) -->
            <div v-if="viewStyle === 'matrix'" class="d-flex flex-column flex-grow-1 overflow-hidden">
              <div
                v-if="isMatrixLocked"
                class="px-3 py-2 bg-warning-subtle border-top border-bottom d-flex align-items-center justify-content-between gap-2 text-dark"
              >
                <span class="small fw-semibold">
                  <i class="bi bi-lock-fill text-warning me-1"></i>
                  ตารางเวรเดือนนี้ถูกล็อกป้องกันการแก้ไขอยู่ (กดปุ่ม <strong>ปลดล็อกแก้ไข</strong> ด้านบนหากต้องการปรับเปลี่ยน)
                </span>
              </div>
              <div v-else class="px-3 py-2 bg-light border-top border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                  <span class="small fw-bold text-secondary">
                    <i class="bi bi-brush me-1"></i> เลือกประเภทเวรเพื่อคลิกลงตาราง:
                  </span>
                  <button
                    type="button"
                    class="btn btn-sm rounded-pill px-3 fw-semibold"
                    :class="matrixBrush === 0 ? 'btn-primary shadow-sm' : 'btn-outline-primary bg-white'"
                    @click="matrixBrush = 0"
                  >
                    <span class="badge bg-white text-primary me-1">X</span> เวรปกติ
                  </button>
                  <button
                    type="button"
                    class="btn btn-sm rounded-pill px-3 fw-semibold"
                    :class="matrixBrush === 1 ? 'btn-warning text-dark shadow-sm' : 'btn-outline-warning text-dark bg-white'"
                    @click="matrixBrush = 1"
                  >
                    <span class="badge bg-dark text-warning me-1">พ</span> วันหยุดพิเศษ
                  </button>
                  <button
                    type="button"
                    class="btn btn-sm rounded-pill px-3 fw-semibold"
                    :class="matrixBrush === 2 ? 'btn-danger shadow-sm' : 'btn-outline-danger bg-white'"
                    @click="matrixBrush = 2"
                  >
                    <span class="badge bg-white text-danger me-1">2x</span> เรท 2 เท่า
                  </button>
                  <button
                    type="button"
                    class="btn btn-sm rounded-pill px-3 fw-semibold"
                    :class="matrixBrush === 'eraser' ? 'btn-secondary shadow-sm' : 'btn-outline-secondary bg-white'"
                    @click="matrixBrush = 'eraser'"
                  >
                    <i class="bi bi-eraser me-1"></i> ล้างช่อง
                  </button>
                </div>
                <span class="small text-muted">
                  * คลิกที่ช่องเพื่อลงเวร หรือคลิกซ้ำเพื่อลบออก
                </span>
              </div>

              <div class="table-responsive flex-grow-1 bg-white">
                <table class="table table-bordered table-hover align-middle mb-0 matrix-table">
                  <thead class="table-light sticky-top" style="z-index: 5">
                    <tr>
                      <th class="matrix-name-col bg-light">ชื่อ - สกุล</th>
                      <th
                        v-for="d in matrixDays"
                        :key="'mh-' + d"
                        class="text-center p-1 matrix-day-col"
                        :class="{
                          'matrix-weekend': isMatrixHolidayOrWeekend(d) && !isMatrixHoliday(d),
                          'matrix-holiday': isMatrixHoliday(d),
                          'matrix-today': isMatrixToday(d)
                        }"
                        :title="getHolidayName(d)"
                      >
                        <div style="font-size: 0.72rem; line-height: 1.1" :class="{ 'text-danger fw-bold': isMatrixHoliday(d) }">
                          {{ d }}
                        </div>
                        <div class="text-muted" style="font-size: 0.65rem; font-weight: 500">
                          {{ getThaiWeekdayShort(d) }}
                        </div>
                        <div v-if="isMatrixHoliday(d)" class="mx-auto mt-1 rounded-circle bg-danger" style="width: 4px; height: 4px"></div>
                      </th>
                      <th class="text-center bg-light" style="min-width: 52px">รวม</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-if="tabEmployees.length === 0">
                      <td :colspan="matrixDays.length + 2" class="text-center text-muted py-4">
                        ไม่พบรายชื่อเจ้าหน้าที่ในกลุ่มงานนี้
                      </td>
                    </tr>
                    <tr v-for="(emp, idx) in tabEmployees" :key="'mr-' + emp.id">
                      <td class="matrix-name-col bg-white">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                          <div style="min-width: 0">
                            <div class="fw-semibold small text-dark text-truncate" style="max-width: 175px">
                              {{ emp.name }}
                            </div>
                            <div v-if="emp.phone" class="text-muted" style="font-size: 0.72rem">
                              <i class="bi bi-telephone me-1"></i>{{ emp.phone }}
                            </div>
                          </div>
                          <div v-if="!isMatrixLocked" class="d-flex align-items-center gap-1 flex-shrink-0">
                            <button
                              type="button"
                              class="btn btn-sm btn-link p-0 text-secondary"
                              :disabled="idx === 0"
                              @click="moveEmployeeOrder(idx, -1)"
                              title="เลื่อนขึ้น"
                            >
                              <i class="bi bi-arrow-up-short fs-6"></i>
                            </button>
                            <button
                              type="button"
                              class="btn btn-sm btn-link p-0 text-secondary"
                              :disabled="idx === tabEmployees.length - 1"
                              @click="moveEmployeeOrder(idx, 1)"
                              title="เลื่อนลง"
                            >
                              <i class="bi bi-arrow-down-short fs-6"></i>
                            </button>
                          </div>
                        </div>
                      </td>
                      <td
                        v-for="d in matrixDays"
                        :key="'mc-' + emp.id + '-' + d"
                        class="text-center p-0 matrix-cell"
                        :class="{
                          'matrix-weekend': isMatrixHolidayOrWeekend(d) && !isMatrixHoliday(d),
                          'matrix-holiday': isMatrixHoliday(d),
                          'matrix-today': isMatrixToday(d),
                          'opacity-50': savingCellKey === emp.id + '-' + d
                        }"
                        :title="getHolidayName(d)"
                        @click="toggleMatrixCell(emp, d)"
                      >
                        <template v-if="getMatrixCellBadge(emp, d)">
                          <span
                            class="matrix-pill"
                            :class="getMatrixCellBadge(emp, d).cls"
                            :title="getMatrixCellBadge(emp, d).title"
                          >
                            {{ getMatrixCellBadge(emp, d).label }}
                          </span>
                        </template>
                      </td>
                      <td class="text-center fw-bold text-purple bg-light">
                        {{ countEmployeeShifts(emp) }}
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <template v-else>
              <div class="calendar-grid-header bg-light border-top border-bottom">
                <div
                  v-for="day in weekDays"
                  :key="day"
                  class="text-center py-2 fw-bold text-secondary small"
                >
                  {{ day }}
                </div>
              </div>

              <div class="calendar-grid-body flex-grow-1 bg-light">
                <div
                  v-for="(date, index) in calendarDays"
                  :key="index"
                  class="calendar-cell bg-white border-end border-bottom p-2 position-relative d-flex flex-column"
                  :class="{ 'text-muted bg-light-subtle': !date.isCurrentMonth }"
                >
                  <div class="d-flex justify-content-between align-items-start mb-1">
                    <span
                      class="date-number d-flex align-items-center justify-content-center"
                      :class="{ 'today-circle': date.isToday }"
                    >
                      {{ date.day }}
                    </span>
                  </div>

                  <div class="shift-container custom-scrollbar flex-grow-1">
                    <div
                      v-for="(staff, sIdx) in getStaffOnDuty(date.day, date.isCurrentMonth)"
                      :key="sIdx"
                      class="badge w-100 text-start fw-normal mb-1 d-flex justify-content-between align-items-center shadow-sm border"
                      :class="getShiftClass(staff.shift)"
                    >
                      <span class="text-truncate" style="max-width: 70%">{{ staff.name }}</span>
                      <span class="fw-bold small opacity-75">{{ staff.shift }}</span>
                    </div>
                  </div>
                </div>
              </div>
            </template>
          </div>
        </div>
      </div>
    </main>

    <!-- Modal จัดการพนักงาน (เรท OT) -->
    <div
      v-if="showEmployeesModal"
      class="modal fade show d-block"
      tabindex="-1"
      style="background-color: rgba(0, 0, 0, 0.5); z-index: 1055"
    >
      <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow">
          <div class="modal-header bg-info text-white">
            <h5 class="modal-title fw-bold">
              <i class="bi bi-person-lines-fill me-2"></i>จัดการพนักงานและเรท OT ({{ currentTabName }})
            </h5>
            <button
              type="button"
              class="btn-close btn-close-white"
              @click="showEmployeesModal = false"
            ></button>
          </div>
          <div class="modal-body p-0">
            <!-- ฟอร์มเพิ่มพนักงานใหม่ -->
            <div class="p-3 bg-light border-bottom">
              <div class="small fw-bold text-secondary mb-2">
                <i class="bi bi-person-plus-fill text-primary me-1"></i>เพิ่มพนักงานขึ้นเวรใหม่ ({{ currentTabName }})
              </div>
              <div class="row g-2 align-items-center">
                <div class="col-md-3">
                  <input
                    type="text"
                    class="form-control form-control-sm"
                    v-model="newEmpForm.name"
                    placeholder="ชื่อ - สกุล *"
                  />
                </div>
                <div class="col-md-2">
                  <input
                    type="text"
                    class="form-control form-control-sm"
                    v-model="newEmpForm.position"
                    placeholder="ตำแหน่ง"
                  />
                </div>
                <div class="col-6 col-md-1">
                  <input
                    type="number"
                    class="form-control form-control-sm text-center"
                    v-model.number="newEmpForm.rate_holiday"
                    placeholder="วันหยุด"
                    title="เรทวันหยุด"
                  />
                </div>
                <div class="col-6 col-md-1">
                  <input
                    type="number"
                    class="form-control form-control-sm text-center"
                    v-model.number="newEmpForm.rate_weekday"
                    placeholder="ทำการ"
                    title="เรททำการ"
                  />
                </div>
                <div class="col-6 col-md-2">
                  <input
                    type="number"
                    class="form-control form-control-sm text-center"
                    v-model.number="newEmpForm.rate_holiday_special"
                    placeholder="หยุด(พิเศษ)"
                    title="เรทวันหยุด(พิเศษ)"
                  />
                </div>
                <div class="col-6 col-md-1">
                  <input
                    type="number"
                    class="form-control form-control-sm text-center"
                    v-model.number="newEmpForm.rate_weekday_special"
                    placeholder="2 เท่า"
                    title="เรทวันหยุด 2 เท่า"
                  />
                </div>
                <div class="col-md-2">
                  <button
                    type="button"
                    class="btn btn-sm btn-primary w-100 fw-semibold"
                    :disabled="addingEmp || !newEmpForm.name.trim()"
                    @click="addEmployee"
                  >
                    <span v-if="addingEmp" class="spinner-border spinner-border-sm me-1"></span>
                    <i v-else class="bi bi-plus-lg me-1"></i>เพิ่มพนักงาน
                  </button>
                </div>
              </div>
            </div>

            <div class="table-responsive" style="max-height: 460px">
              <table class="table table-hover table-bordered mb-0 align-middle">
                <thead class="table-light position-sticky top-0 shadow-sm" style="z-index: 1">
                  <tr>
                    <th>ชื่อ</th>
                    <th>ตำแหน่ง</th>
                    <th class="text-center">เรทวันหยุด</th>
                    <th class="text-center">เรททำการ</th>
                    <th class="text-center">เรทวันหยุด(พิเศษ)</th>
                    <th class="text-center">เรทวันหยุด 2 เท่า</th>
                    <th class="text-center">จัดการ</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="emp in tabEmployees" :key="'emp-m-' + emp.id">
                    <td class="text-nowrap fw-semibold">{{ emp.name }}</td>
                    <td>
                      <input
                        type="text"
                        class="form-control form-control-sm"
                        v-model="emp.position"
                        placeholder="ตำแหน่ง"
                      />
                    </td>
                    <td>
                      <input
                        type="number"
                        class="form-control form-control-sm text-center"
                        v-model="emp.rate_holiday"
                      />
                    </td>
                    <td>
                      <input
                        type="number"
                        class="form-control form-control-sm text-center"
                        v-model="emp.rate_weekday"
                      />
                    </td>
                    <td>
                      <input
                        type="number"
                        class="form-control form-control-sm text-center"
                        v-model="emp.rate_holiday_special"
                      />
                    </td>
                    <td>
                      <input
                        type="number"
                        class="form-control form-control-sm text-center"
                        v-model="emp.rate_weekday_special"
                      />
                    </td>
                    <td class="text-center text-nowrap">
                      <button
                        type="button"
                        class="btn btn-sm btn-success text-nowrap me-1"
                        :disabled="savingEmpId === emp.id"
                        @click="saveEmployee(emp)"
                      >
                        <span v-if="savingEmpId === emp.id" class="spinner-border spinner-border-sm me-1"></span>
                        <i v-else class="bi bi-floppy me-1"></i>
                        บันทึก
                      </button>
                      <button
                        type="button"
                        class="btn btn-sm btn-outline-danger"
                        :disabled="savingEmpId === emp.id"
                        @click="deleteEmployee(emp)"
                        title="ลบพนักงานออกจากการขึ้นเวร"
                      >
                        <i class="bi bi-trash"></i>
                      </button>
                    </td>
                  </tr>
                  <tr v-if="tabEmployees.length === 0">
                    <td colspan="7" class="text-center text-muted py-3">ไม่พบข้อมูลพนักงาน</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" @click="showEmployeesModal = false">
              ปิด
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal for Adding Forgotten Time -->
    <div
      v-if="showScanModal"
      class="modal fade show d-block"
      tabindex="-1"
      role="dialog"
      style="background-color: rgba(0, 0, 0, 0.5)"
    >
      <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
          <div class="modal-header border-0 text-white px-4 py-3" style="background: linear-gradient(135deg, #4f46e5, #7c3aed)">
            <div class="d-flex align-items-center gap-3">
              <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; background: rgba(255,255,255,0.2)">
                <i class="bi bi-clock-history fs-5"></i>
              </div>
              <div>
                <h5 class="modal-title fw-bold mb-0">เพิ่มเวลาที่ลืมลง (รายเดือน)</h5>
                <div class="small opacity-90">เลือกชื่อและเดือน เพื่อตรวจดูเวลาที่มีอยู่แล้วและเติมเฉพาะวันที่ลืมสแกน</div>
              </div>
            </div>
            <button type="button" class="btn-close btn-close-white" @click="closeScanModal"></button>
          </div>
          <div class="modal-body p-4 bg-light-subtle">
            <form @submit.prevent="submitScanForm">
              <!-- เลือกเจ้าหน้าที่ + เดือน/ปี -->
              <div class="card border-0 shadow-sm rounded-4 mb-3">
                <div class="card-body p-3">
                  <div class="row g-3 align-items-end">
                    <div class="col-md-6 position-relative">
                      <label class="form-label fw-semibold small text-secondary mb-1">ชื่อเจ้าหน้าที่ <span class="text-danger">*</span></label>
                      <div
                        v-if="scanForm.target_user_id"
                        class="d-flex align-items-center justify-content-between border rounded-3 px-3 py-2 bg-primary-subtle border-primary-subtle"
                      >
                        <div class="fw-semibold text-primary text-truncate">
                          <i class="bi bi-person-check-fill me-2"></i>{{ getSelectedStaffName }}
                        </div>
                        <button
                          type="button"
                          class="btn btn-sm btn-light border rounded-pill px-3 flex-shrink-0 fw-semibold"
                          @click="scanForm.target_user_id = ''; searchQuery = ''; showScanStaffDropdown = false; scanMonthLogs = []"
                        >
                          เปลี่ยนคน
                        </button>
                      </div>
                      <div v-else>
                        <div class="input-group">
                          <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                          <input
                            type="text"
                            class="form-control"
                            placeholder="พิมพ์ชื่อเจ้าหน้าที่เพื่อค้นหา..."
                            v-model="searchQuery"
                            @input="showScanStaffDropdown = searchQuery.trim().length > 0"
                          />
                        </div>
                        <div
                          v-if="showScanStaffDropdown && searchQuery.trim().length > 0"
                          class="list-group position-absolute w-100 shadow mt-1 rounded-3"
                          style="max-height: 220px; overflow-y: auto; z-index: 30"
                        >
                          <button
                            v-for="staff in filteredStaffList"
                            :key="staff.ID"
                            type="button"
                            class="list-group-item list-group-item-action py-2 d-flex justify-content-between align-items-center"
                            @click="selectScanStaff(staff)"
                          >
                            <span class="fw-medium">{{ staff.FULLNAME }}</span>
                            <span v-if="staff.HR_POSITION_NAME" class="small text-muted">{{ staff.HR_POSITION_NAME }}</span>
                          </button>
                          <div v-if="filteredStaffList.length === 0" class="list-group-item text-muted small text-center py-2">
                            ไม่พบรายชื่อที่ค้นหา
                          </div>
                        </div>
                      </div>
                    </div>

                    <div class="col-6 col-md-3">
                      <label class="form-label fw-semibold small text-secondary mb-1">เดือน</label>
                      <select class="form-select" v-model.number="scanMonth" @change="loadScanMonthLogs">
                        <option v-for="(mName, mIdx) in months" :key="'sm-' + mIdx" :value="mIdx + 1">
                          {{ mName }}
                        </option>
                      </select>
                    </div>

                    <div class="col-6 col-md-3">
                      <label class="form-label fw-semibold small text-secondary mb-1">ปี (ค.ศ.)</label>
                      <select class="form-select" v-model.number="scanYear" @change="loadScanMonthLogs">
                        <option v-for="yr in [currentYear - 1, currentYear, currentYear + 1]" :key="'sy-' + yr" :value="yr">
                          {{ yr }} ({{ yr + 543 }})
                        </option>
                      </select>
                    </div>
                  </div>
                </div>
              </div>

              <!-- ตารางทั้งเดือน -->
              <div v-if="!scanForm.target_user_id" class="card border-0 shadow-sm rounded-4">
                <div class="card-body text-center py-5 text-muted">
                  <i class="bi bi-person-search fs-1 d-block mb-2 text-primary opacity-50"></i>
                  <div class="fw-semibold text-dark">เลือกชื่อเจ้าหน้าที่ด้านบน</div>
                  <div class="small">เพื่อแสดงรายการวันทั้งหมดในเดือน {{ months[scanMonth - 1] }} {{ scanYear + 543 }}</div>
                </div>
              </div>

              <div v-else-if="isScanMonthLoading" class="card border-0 shadow-sm rounded-4">
                <div class="card-body text-center py-5 text-muted">
                  <div class="spinner-border text-primary me-2"></div> กำลังโหลดข้อมูลเวลาสแกนทั้งเดือน...
                </div>
              </div>

              <div v-else>
                <!-- Filter & Summary Strip -->
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                  <div class="d-flex flex-wrap gap-2">
                    <button
                      type="button"
                      class="btn btn-sm rounded-pill px-3 fw-semibold"
                      :class="!scanOnlyMissing ? 'btn-primary shadow-sm' : 'btn-white border text-secondary'"
                      @click="scanOnlyMissing = false"
                    >
                      ทั้งหมด ({{ scanMonthRows.length }} วัน)
                    </button>
                    <button
                      type="button"
                      class="btn btn-sm rounded-pill px-3 fw-semibold"
                      :class="scanOnlyMissing ? 'btn-warning text-dark shadow-sm' : 'btn-white border text-secondary'"
                      @click="scanOnlyMissing = true"
                    >
                      <i class="bi bi-exclamation-circle me-1"></i>เฉพาะวันที่ยังไม่มี/ไม่ครบ ({{ missingScanDaysCount }} วัน)
                    </button>
                  </div>
                  <button
                    v-if="pendingScanCount > 0"
                    type="button"
                    class="btn btn-sm btn-outline-danger rounded-pill px-3"
                    @click="clearAllPendingScans"
                  >
                    <i class="bi bi-eraser me-1"></i>ล้างที่กรอก ({{ pendingScanCount }})
                  </button>
                </div>

                <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-3">
                  <div class="table-responsive" style="max-height: 50vh; overflow-y: auto">
                    <table class="table table-sm table-hover align-middle mb-0">
                      <thead class="table-light sticky-top" style="z-index: 5">
                        <tr class="small text-secondary">
                          <th class="ps-3 py-2" style="width: 155px">วันที่</th>
                          <th class="py-2">เวลาที่ลงไว้แล้วในระบบ</th>
                          <th class="py-2" style="width: 165px">เพิ่มเวลาเข้า (C/In)</th>
                          <th class="py-2 pe-3" style="width: 165px">เพิ่มเวลาออก (C/Out)</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr v-if="displayedScanMonthRows.length === 0">
                          <td colspan="4" class="text-center py-4 text-muted">
                            ไม่พบวันที่ขาดเวลาสแกนในเดือนนี้
                          </td>
                        </tr>
                        <tr
                          v-for="row in displayedScanMonthRows"
                          :key="row.date"
                          :style="
                            row.addInTime || row.addOutTime
                              ? 'background-color: #f0fdf4'
                              : row.isWeekend
                              ? 'background-color: #fff5f5'
                              : ''
                          "
                        >
                          <td class="ps-3">
                            <div class="d-flex align-items-center gap-2">
                              <span
                                class="badge rounded-pill"
                                :class="row.isWeekend ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-light text-dark border'"
                                style="min-width: 34px"
                              >
                                {{ row.dayName }}
                              </span>
                              <span class="fw-semibold small text-dark">{{ row.day }} {{ months[scanMonth - 1] }}</span>
                            </div>
                          </td>
                          <td>
                            <div class="d-flex flex-wrap align-items-center gap-1">
                              <span
                                v-for="(ex, eIdx) in row.existing"
                                :key="row.date + '-ex-' + eIdx"
                                class="badge rounded-pill px-2 py-1"
                                :class="ex.type === 'C/In' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-info-subtle text-info-emphasis border border-info-subtle'"
                              >
                                {{ ex.type === 'C/In' ? 'เข้า' : 'ออก' }} {{ String(ex.time || '').slice(0, 5) }}
                              </span>
                              <span
                                v-if="!row.hasIn"
                                class="badge rounded-pill bg-light text-danger border border-danger-subtle opacity-75"
                              >
                                ขาดเข้า
                              </span>
                              <span
                                v-if="!row.hasOut"
                                class="badge rounded-pill bg-light text-warning-emphasis border border-warning-subtle opacity-75"
                              >
                                ขาดออก
                              </span>
                            </div>
                          </td>
                          <td>
                            <input
                              v-if="!row.hasIn"
                              type="time"
                              class="form-control form-control-sm rounded-3"
                              :class="{ 'border-success bg-success-subtle fw-semibold': row.addInTime }"
                              v-model="row.addInTime"
                            />
                            <span v-else class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">
                              <i class="bi bi-check-lg me-1"></i>ลงแล้ว
                            </span>
                          </td>
                          <td class="pe-3">
                            <input
                              v-if="!row.hasOut"
                              type="time"
                              class="form-control form-control-sm rounded-3"
                              :class="{ 'border-success bg-success-subtle fw-semibold': row.addOutTime }"
                              v-model="row.addOutTime"
                            />
                            <span v-else class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill px-2 py-1">
                              <i class="bi bi-check-lg me-1"></i>ลงแล้ว
                            </span>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>

              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2">
                <div class="small fw-semibold">
                  <span v-if="pendingScanCount > 0" class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2">
                    <i class="bi bi-check-circle-fill me-1"></i>พร้อมบันทึก {{ pendingScanCount }} รายการ
                  </span>
                  <span v-else class="text-muted">กรอกเวลาที่ต้องการเพิ่มในตารางด้านบน</span>
                </div>
                <div class="d-flex gap-2">
                  <button type="button" class="btn btn-light border rounded-pill px-4" @click="closeScanModal">
                    ยกเลิก
                  </button>
                  <button
                    type="submit"
                    class="btn btn-primary rounded-pill px-4 fw-semibold shadow-sm"
                    :disabled="pendingScanCount === 0"
                  >
                    <i class="bi bi-save me-1"></i>บันทึกทั้งหมด ({{ pendingScanCount }})
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal for Processing Time -->
    <!-- ... (Process Modal logic remains same) ... -->

    <!-- Modal for Checking Time (New) -->
    <div
      v-if="showCheckTimeModal"
      class="modal fade show d-block"
      tabindex="-1"
      role="dialog"
      style="background-color: rgba(0, 0, 0, 0.5)"
    >
      <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
          <div class="modal-header border-0 text-white px-4 py-3" style="background: linear-gradient(135deg, #0284c7, #0ea5e9)">
            <div class="d-flex align-items-center gap-3">
              <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; background: rgba(255,255,255,0.2)">
                <i class="bi bi-fingerprint fs-4"></i>
              </div>
              <div>
                <h5 class="modal-title fw-bold mb-0">ตรวจสอบเวลาสแกนนิ้ว</h5>
                <div class="small opacity-90">ค้นหาและแก้ไขหรือลบรายการเวลาสแกนนิ้วรายบุคคล</div>
              </div>
            </div>
            <button type="button" class="btn-close btn-close-white" @click="closeCheckTimeModal"></button>
          </div>
          <div class="modal-body p-4 bg-light-subtle">
            <!-- Filter Card -->
            <div class="card border-0 shadow-sm rounded-4 mb-3">
              <div class="card-body p-3">
                <div class="row g-3 align-items-end">
                  <div class="col-md-6 position-relative">
                    <label class="form-label small fw-semibold text-secondary mb-1">เจ้าหน้าที่</label>
                    <div
                      v-if="checkTimeUserId"
                      class="d-flex align-items-center justify-content-between border rounded-3 px-3 py-2 bg-info-subtle border-info-subtle"
                    >
                      <div class="fw-semibold text-info-emphasis text-truncate">
                        <i class="bi bi-person-check-fill me-2"></i>{{ getSelectedCheckTimeStaffName }}
                      </div>
                      <button
                        type="button"
                        class="btn btn-sm btn-light border rounded-pill px-3 flex-shrink-0 fw-semibold"
                        @click="checkTimeUserId = ''; checkTimeSearch = ''; showCheckTimeDropdown = false; checkTimeLogs = []"
                      >
                        เปลี่ยนคน
                      </button>
                    </div>
                    <div v-else>
                      <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input
                          type="text"
                          class="form-control"
                          placeholder="พิมพ์ชื่อเจ้าหน้าที่เพื่อค้นหา..."
                          v-model="checkTimeSearch"
                          @input="showCheckTimeDropdown = checkTimeSearch.trim().length > 0"
                        />
                      </div>
                      <div
                        v-if="showCheckTimeDropdown && checkTimeSearch.trim().length > 0"
                        class="list-group position-absolute w-100 shadow mt-1 rounded-3"
                        style="max-height: 220px; overflow-y: auto; z-index: 30"
                      >
                        <button
                          v-for="staff in filteredCheckTimeStaffList"
                          :key="staff.ID"
                          type="button"
                          class="list-group-item list-group-item-action py-2 d-flex justify-content-between align-items-center"
                          @click="selectCheckTimeStaff(staff)"
                        >
                          <span class="fw-medium">{{ staff.FULLNAME }}</span>
                          <span v-if="staff.HR_POSITION_NAME" class="small text-muted">{{ staff.HR_POSITION_NAME }}</span>
                        </button>
                        <div v-if="filteredCheckTimeStaffList.length === 0" class="list-group-item text-muted small text-center py-2">
                          ไม่พบรายชื่อที่ค้นหา
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="col-5 col-md-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">เดือน</label>
                    <select class="form-select" v-model="checkTimeMonth" @change="fetchCheckTimeLogs">
                      <option v-for="(m, i) in months" :key="i" :value="i + 1">{{ m }}</option>
                    </select>
                  </div>
                  <div class="col-4 col-md-2">
                    <label class="form-label small fw-semibold text-secondary mb-1">ปี</label>
                    <select class="form-select" v-model="checkTimeYear" @change="fetchCheckTimeLogs">
                      <option
                        v-for="y in [currentYear - 1, currentYear, currentYear + 1]"
                        :key="y"
                        :value="y"
                      >
                        {{ y + 543 }}
                      </option>
                    </select>
                  </div>
                  <div class="col-3 col-md-1 text-end">
                    <button
                      type="button"
                      class="btn btn-info text-white rounded-3 w-100"
                      @click="fetchCheckTimeLogs"
                      :disabled="!checkTimeUserId || isCheckTimeLoading"
                      title="รีเฟรชข้อมูล"
                    >
                      <i class="bi bi-arrow-clockwise"></i>
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <div v-if="!checkTimeUserId" class="card border-0 shadow-sm rounded-4">
              <div class="card-body text-center py-5 text-muted">
                <i class="bi bi-person-search fs-1 d-block mb-2 text-info opacity-50"></i>
                <div class="fw-semibold text-dark">พิมพ์ค้นหาชื่อเจ้าหน้าที่ด้านบน</div>
                <div class="small">เพื่อแสดงประวัติเวลาสแกนนิ้วในเดือน {{ months[checkTimeMonth - 1] }} {{ checkTimeYear + 543 }}</div>
              </div>
            </div>

            <div v-else-if="isCheckTimeLoading" class="card border-0 shadow-sm rounded-4">
              <div class="card-body text-center py-5 text-muted">
                <div class="spinner-border text-info me-2" role="status"></div> กำลังโหลดข้อมูลเวลาสแกนนิ้ว...
              </div>
            </div>

            <div v-else-if="checkTimeLogs && checkTimeLogs.length > 0">
              <!-- Summary & Type Filter -->
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div class="d-flex flex-wrap gap-2">
                  <button
                    type="button"
                    class="btn btn-sm rounded-pill px-3 fw-semibold"
                    :class="checkTimeTypeFilter === 'all' ? 'btn-info text-white shadow-sm' : 'btn-white border text-secondary'"
                    @click="checkTimeTypeFilter = 'all'"
                  >
                    ทั้งหมด ({{ checkTimeLogs.length }})
                  </button>
                  <button
                    type="button"
                    class="btn btn-sm rounded-pill px-3 fw-semibold"
                    :class="checkTimeTypeFilter === 'C/In' ? 'btn-success text-white shadow-sm' : 'btn-white border text-secondary'"
                    @click="checkTimeTypeFilter = 'C/In'"
                  >
                    เข้า ({{ checkTimeLogs.filter((l) => l.type === 'C/In').length }})
                  </button>
                  <button
                    type="button"
                    class="btn btn-sm rounded-pill px-3 fw-semibold"
                    :class="checkTimeTypeFilter === 'C/Out' ? 'btn-primary text-white shadow-sm' : 'btn-white border text-secondary'"
                    @click="checkTimeTypeFilter = 'C/Out'"
                  >
                    ออก ({{ checkTimeLogs.filter((l) => l.type === 'C/Out').length }})
                  </button>
                </div>
              </div>

              <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="table-responsive" style="max-height: 52vh; overflow-y: auto">
                  <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light sticky-top" style="z-index: 5">
                      <tr class="small text-secondary">
                        <th class="ps-3 py-2">วันที่</th>
                        <th class="py-2" style="width: 150px">เวลา</th>
                        <th class="py-2" style="width: 155px">ประเภท</th>
                        <th class="py-2 pe-3 text-center" style="width: 110px">จัดการ</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(log, idx) in filteredCheckTimeLogs" :key="log.id || idx">
                        <td class="ps-3 fw-semibold small text-dark">{{ formatScanDateThai(log.date) }}</td>
                        <td>
                          <input
                            type="time"
                            class="form-control form-control-sm rounded-3"
                            v-model="log.time"
                          />
                        </td>
                        <td>
                          <select
                            class="form-select form-select-sm rounded-3 fw-semibold"
                            :class="log.type === 'C/In' ? 'text-success border-success-subtle bg-success-subtle' : 'text-primary border-primary-subtle bg-primary-subtle'"
                            v-model="log.type"
                          >
                            <option value="C/In">เข้า (C/In)</option>
                            <option value="C/Out">ออก (C/Out)</option>
                          </select>
                        </td>
                        <td class="text-center pe-3">
                          <button
                            type="button"
                            class="btn btn-sm btn-outline-success rounded-3 me-1"
                            @click="updateFingerScan(log)"
                            title="บันทึกการแก้ไข"
                          >
                            <i class="bi bi-check-lg"></i>
                          </button>
                          <button
                            type="button"
                            class="btn btn-sm btn-outline-danger rounded-3"
                            @click="deleteFingerScan(log)"
                            title="ลบรายการ"
                          >
                            <i class="bi bi-trash"></i>
                          </button>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
            <div v-else class="text-center text-muted py-3">- ไม่พบข้อมูล -</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal for Processing Time -->
    <div
      v-if="showProcessModal"
      class="modal fade show d-block"
      tabindex="-1"
      role="dialog"
      style="background-color: rgba(15, 23, 42, 0.55); backdrop-filter: blur(4px);"
      @click.self="closeProcessModal"
    >
      <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;" role="document">
        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
          <div class="modal-header bg-white border-bottom px-4 py-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
              <div
                class="rounded-3 d-flex align-items-center justify-content-center bg-warning-subtle text-warning-emphasis"
                style="width: 42px; height: 42px;"
              >
                <i class="bi bi-clock-history fs-5"></i>
              </div>
              <div>
                <h5 class="modal-title fw-bold mb-0 text-dark">ประมวลผลเวลาเข้า-ออก</h5>
                <small class="text-muted">คำนวณเวลาสแกนนิ้วประจำเดือนใหม่</small>
              </div>
            </div>
            <button type="button" class="btn-close" @click="closeProcessModal"></button>
          </div>
          <div class="modal-body p-4 bg-light-subtle">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <span class="small fw-semibold text-secondary">เลือกช่วงเวลา</span>
              <div class="d-flex gap-1">
                <button
                  type="button"
                  class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-0 bg-white"
                  style="font-size: 0.75rem;"
                  @click="
                    processForm.month = new Date().getMonth() + 1;
                    processForm.year = new Date().getFullYear();
                  "
                >
                  เดือนนี้
                </button>
                <button
                  type="button"
                  class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-0 bg-white"
                  style="font-size: 0.75rem;"
                  @click="
                    (() => {
                      const d = new Date();
                      d.setMonth(d.getMonth() - 1);
                      processForm.month = d.getMonth() + 1;
                      processForm.year = d.getFullYear();
                    })()
                  "
                >
                  เดือนที่แล้ว
                </button>
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-7">
                <label class="form-label fw-semibold small text-dark mb-1">เดือน</label>
                <select class="form-select rounded-3 shadow-xs" v-model="processForm.month">
                  <option v-for="(m, i) in months" :key="i" :value="i + 1">{{ m }}</option>
                </select>
              </div>
              <div class="col-5">
                <label class="form-label fw-semibold small text-dark mb-1">ปี (พ.ศ.)</label>
                <select class="form-select rounded-3 shadow-xs" v-model="processForm.year">
                  <option
                    v-for="y in [currentYear - 1, currentYear, currentYear + 1]"
                    :key="y"
                    :value="y"
                  >
                    {{ y + 543 }} ({{ y }})
                  </option>
                </select>
              </div>
            </div>

            <div class="alert alert-warning border-0 bg-warning-subtle text-dark rounded-3 d-flex align-items-start gap-2 mb-0 py-2 px-3 small">
              <i class="bi bi-exclamation-triangle-fill text-warning-emphasis mt-1"></i>
              <div>
                ข้อมูลสรุปเวลาเดิมของเดือนที่เลือกจะถูกล้างและคำนวณใหม่จากบันทึกสแกนนิ้วล่าสุด
              </div>
            </div>
          </div>
          <div class="modal-footer bg-white border-top px-4 py-3 d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-light border rounded-pill px-4" @click="closeProcessModal">
              ยกเลิก
            </button>
            <button
              type="button"
              class="btn btn-warning text-dark fw-bold rounded-pill px-4 shadow-xs"
              @click="confirmProcessTime"
            >
              <i class="bi bi-play-circle-fill me-1"></i>ยืนยันประมวลผล
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal for Working Days Management -->
  <div
    v-if="showWorkingDaysModal"
    class="modal fade show d-block"
    tabindex="-1"
    role="dialog"
    style="background-color: rgba(0, 0, 0, 0.5)"
  >
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white border-0">
          <h5 class="modal-title fw-bold">
            <i class="bi bi-calendar-check me-2"></i>จัดการวันทำการ
          </h5>
          <button
            type="button"
            class="btn-close btn-close-white"
            @click="closeWorkingDaysModal"
          ></button>
        </div>
        <div class="modal-body p-4">
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label fw-bold small">เดือน</label>
              <select
                class="form-select"
                v-model="workingDaysForm.month"
                @change="fetchWorkingDays"
              >
                <option v-for="(m, i) in months" :key="i" :value="i + 1">{{ m }}</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label fw-bold small">ปี (ค.ศ.)</label>
              <select class="form-select" v-model="workingDaysForm.year" @change="fetchWorkingDays">
                <option
                  v-for="y in [currentYear - 1, currentYear, currentYear + 1]"
                  :key="y"
                  :value="y"
                >
                  {{ y }} ({{ y + 543 }})
                </option>
              </select>
            </div>
          </div>

          <div v-if="isLoadingWorkingDays" class="text-center py-3">
            <div class="spinner-border text-primary" role="status">
              <span class="visually-hidden">Loading...</span>
            </div>
          </div>

          <div v-else>
            <div v-if="workingDaysList.length > 0">
              <h6 class="fw-bold text-success mb-2">
                <i class="bi bi-check-circle-fill me-1"></i> มีข้อมูลวันทำการแล้ว ({{
                  workingDaysList.length
                }}
                วัน)
              </h6>
              <div
                class="border rounded p-2 bg-light custom-scrollbar"
                style="max-height: 200px; overflow-y: auto"
              >
                <div class="d-flex flex-wrap gap-2">
                  <span
                    v-for="(date, idx) in workingDaysList"
                    :key="idx"
                    class="badge bg-white text-dark border shadow-sm d-flex align-items-center gap-2"
                  >
                    {{ formatDate(date.gov_date) }}
                    <button
                      class="btn btn-close btn-close-danger p-1 rounded-circle flex-shrink-0"
                      style="width: 16px; height: 16px; background-size: 8px"
                      @click.stop="deleteWorkingDay(date)"
                      title="ลบวันทำการ"
                    ></button>
                  </span>
                </div>
              </div>
            </div>
            <div v-else class="text-center py-4 border rounded bg-light-subtle">
              <i class="bi bi-calendar-x text-muted fs-1 d-block mb-2"></i>
              <p class="text-muted mb-3">ยังไม่มีข้อมูลวันทำการสำหรับเดือนนี้</p>
              <button class="btn btn-primary shadow-sm" @click="generateWorkingDays">
                <i class="bi bi-magic me-2"></i> สร้างวันทำการ (อัตโนมัติ)
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal for MOPH Daily LINE Notify Preview & Settings -->
  <div
    v-if="showNotifyModal"
    class="modal fade show d-block"
    tabindex="-1"
    role="dialog"
    style="background-color: rgba(0, 0, 0, 0.55); z-index: 1050;"
  >
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
      <div class="modal-content border-0 shadow-lg rounded-4">
        <div class="modal-header bg-success text-white border-0">
          <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
            <i class="bi bi-bell-fill"></i>
            <span>แจ้งเตือนเข้า LINE ผ่าน MOPH Notify (เวรห้องบัตร / ลา / ไปราชการ)</span>
          </h5>
          <button
            type="button"
            class="btn-close btn-close-white"
            @click="closeNotifyModal"
          ></button>
        </div>

        <div class="modal-body p-4 bg-light">
          <div v-if="notifyLoading && !notifyPreview" class="text-center py-5">
            <div class="spinner-border text-success mb-2" role="status"></div>
            <div class="text-muted small">กำลังโหลดข้อมูลแจ้งเตือน...</div>
          </div>

          <div v-else class="row g-4">
            <!-- Left: Live Preview -->
            <div class="col-lg-7">
              <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                  <div>
                    <h6 class="fw-bold text-dark mb-0">
                      <i class="bi bi-eye-fill text-primary me-1"></i> ตัวอย่างข้อความที่จะส่งเข้า LINE
                    </h6>
                    <small class="text-muted" v-if="notifyPreview">
                      ข้อมูล ณ {{ notifyPreview.today_thai }}
                    </small>
                  </div>
                  <div class="d-flex align-items-center gap-2">
                    <input
                      type="date"
                      class="form-control form-control-sm"
                      v-model="notifyTargetDate"
                      @change="fetchNotifyPreview"
                    />
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-primary text-nowrap"
                      @click="fetchNotifyPreview"
                      :disabled="notifyLoading"
                    >
                      <i class="bi bi-arrow-clockwise"></i> รีเฟรช
                    </button>
                  </div>
                </div>

                <div class="card-body p-3" v-if="notifyPreview">
                  <!-- 1. เวรห้องบัตรวันนี้ & พรุ่งนี้ -->
                  <div class="row g-3 mb-3">
                    <div class="col-md-6">
                      <div class="p-3 rounded-3 bg-success-subtle border border-success-subtle h-100">
                        <div class="fw-bold text-success-emphasis mb-2">
                          🏥 เวรห้องบัตรวันนี้ ({{ notifyPreview.today_short }})
                        </div>
                        <ul v-if="notifyPreview.opd_today.length > 0" class="list-unstyled mb-0 small">
                          <li v-for="(p, idx) in notifyPreview.opd_today" :key="idx" class="mb-1 fw-semibold text-dark">
                            {{ idx + 1 }}. {{ p.name }}
                            <span v-if="p.is_special > 0" class="badge bg-warning text-dark ms-1">เสริม</span>
                            <div v-if="p.phone" class="text-muted ms-3" style="font-size: 0.78rem;">โทร: {{ p.phone }}</div>
                          </li>
                        </ul>
                        <div v-else class="text-muted small">- ไม่มีผู้ขึ้นเวรห้องบัตรวันนี้</div>
                      </div>
                    </div>

                    <div class="col-md-6">
                      <div class="p-3 rounded-3 bg-info-subtle border border-info-subtle h-100">
                        <div class="fw-bold text-info-emphasis mb-2">
                          📆 เวรห้องบัตรพรุ่งนี้ ({{ notifyPreview.tomorrow_short }})
                        </div>
                        <ul v-if="notifyPreview.opd_tomorrow.length > 0" class="list-unstyled mb-0 small">
                          <li v-for="(p, idx) in notifyPreview.opd_tomorrow" :key="idx" class="mb-1 fw-semibold text-dark">
                            {{ idx + 1 }}. {{ p.name }}
                            <span v-if="p.is_special > 0" class="badge bg-warning text-dark ms-1">เสริม</span>
                            <div v-if="p.phone" class="text-muted ms-3" style="font-size: 0.78rem;">โทร: {{ p.phone }}</div>
                          </li>
                        </ul>
                        <div v-else class="text-muted small">- ไม่มีผู้ขึ้นเวรห้องบัตรพรุ่งนี้</div>
                      </div>
                    </div>
                  </div>

                  <!-- 2. ลาวันนี้ -->
                  <div class="p-3 rounded-3 bg-warning-subtle border border-warning-subtle mb-3">
                    <div class="fw-bold text-warning-emphasis mb-2">
                      📝 ผู้ลาวันนี้ ({{ notifyPreview.leaves_today.length }} คน)
                    </div>
                    <ul v-if="notifyPreview.leaves_today.length > 0" class="list-unstyled mb-0 small">
                      <li v-for="(lv, idx) in notifyPreview.leaves_today" :key="lv.leave_id || idx" class="mb-2 text-dark">
                        <span class="fw-bold">{{ idx + 1 }}. {{ lv.person_name }}</span>
                        <span class="badge bg-warning text-dark ms-2">{{ lv.leave_type }}</span>
                        <span v-if="!lv.is_approved" class="badge bg-secondary ms-1">รออนุมัติ</span>
                        <div class="text-muted ms-3" style="font-size: 0.8rem;">
                          ช่วง {{ lv.date_range_thai }} <span v-if="lv.dept_name">• {{ lv.dept_name }}</span>
                        </div>
                      </li>
                    </ul>
                    <div v-else class="text-muted small">- ไม่มีผู้ลาวันนี้</div>
                  </div>

                  <!-- 3. ไปราชการวันนี้ -->
                  <div class="p-3 rounded-3 bg-primary-subtle border border-primary-subtle">
                    <div class="fw-bold text-primary-emphasis mb-2">
                      🚗 ไปราชการวันนี้ ({{ notifyPreview.trips_today.length }} รายการ)
                    </div>
                    <ul v-if="notifyPreview.trips_today.length > 0" class="list-unstyled mb-0 small">
                      <li v-for="(tr, idx) in notifyPreview.trips_today" :key="tr.trip_id || idx" class="mb-2 text-dark">
                        <span class="fw-bold">{{ idx + 1 }}. {{ tr.display_names }}</span>
                        <span v-if="!tr.is_approved" class="badge bg-secondary ms-1">รออนุมัติ</span>
                        <div class="text-muted ms-3" style="font-size: 0.8rem;">
                          เรื่อง: {{ tr.title || '-' }}
                          <span v-if="tr.province">({{ tr.province }})</span>
                          • {{ tr.date_range_thai }}
                        </div>
                      </li>
                    </ul>
                    <div v-else class="text-muted small">- ไม่มีผู้ไปราชการวันนี้</div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Right: Settings -->
            <div class="col-lg-5">
              <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white border-bottom py-3">
                  <h6 class="fw-bold text-dark mb-0">
                    <i class="bi bi-sliders text-success me-1"></i> ตั้งค่าช่องทางและขอบเขตข้อมูล
                  </h6>
                </div>
                <div class="card-body p-3 d-flex flex-column gap-3">
                  <div>
                    <label class="form-label small fw-bold mb-1">กลุ่ม LINE ปลายทาง (MOPH Notify)</label>
                    <select class="form-select form-select-sm" v-model="notifyForm.channel_mode">
                      <option v-for="ch in notifyChannels" :key="ch.channel_code" :value="ch.channel_code">
                        {{ ch.channel_name }} ({{ ch.has_keys ? (ch.key_source === 'database' ? 'ฐานข้อมูล' : '.env') : 'ยังไม่ตั้งคีย์' }})
                      </option>
                      <option v-if="notifyForm.channel_mode === 'custom'" value="custom">
                        Custom Key (คีย์ที่บันทึกไว้ก่อนหน้า)
                      </option>
                    </select>
                  </div>

                  <div>
                    <label class="form-label small fw-bold mb-1">ขอบเขตกลุ่มงานสำหรับ "ลา / ไปราชการ"</label>
                    <div class="btn-group btn-group-sm w-100 mb-2">
                      <button
                        type="button"
                        class="btn"
                        :class="notifyDeptPreset === 'default' ? 'btn-primary' : 'btn-outline-primary'"
                        @click="setNotifyDeptPreset('default')"
                      >
                        ดิจิทัล + ประกันฯ (14,27)
                      </button>
                      <button
                        type="button"
                        class="btn"
                        :class="notifyDeptPreset === 'all' ? 'btn-primary' : 'btn-outline-primary'"
                        @click="setNotifyDeptPreset('all')"
                      >
                        ทั้งโรงพยาบาล (ALL)
                      </button>
                      <button
                        type="button"
                        class="btn"
                        :class="notifyDeptPreset === 'custom' ? 'btn-primary' : 'btn-outline-primary'"
                        @click="setNotifyDeptPreset('custom')"
                      >
                        เลือกเอง
                      </button>
                    </div>

                    <div
                      v-if="notifyDeptPreset === 'custom'"
                      class="border rounded p-2 bg-white custom-scrollbar"
                      style="max-height: 150px; overflow-y: auto"
                    >
                      <div v-for="dept in notifyDepartments" :key="dept.HR_DEPARTMENT_SUB_ID" class="form-check small">
                        <input
                          class="form-check-input"
                          type="checkbox"
                          :id="'notify-dept-' + dept.HR_DEPARTMENT_SUB_ID"
                          :value="String(dept.HR_DEPARTMENT_SUB_ID)"
                          v-model="notifySelectedDeptIds"
                          @change="onCustomDeptChange"
                        />
                        <label class="form-check-label" :for="'notify-dept-' + dept.HR_DEPARTMENT_SUB_ID">
                          {{ dept.HR_DEPARTMENT_SUB_ID }}: {{ dept.HR_DEPARTMENT_SUB_NAME }}
                        </label>
                      </div>
                    </div>
                  </div>

                  <div class="form-check form-switch">
                    <input
                      class="form-check-input"
                      type="checkbox"
                      id="notifyIncludeUnapproved"
                      v-model="notifyForm.include_unapproved"
                      @change="fetchNotifyPreview"
                    />
                    <label class="form-check-label small" for="notifyIncludeUnapproved">
                      รวมรายการที่ยังรออนุมัติ (แสดงป้าย [รออนุมัติ])
                    </label>
                  </div>

                  <div class="border-top pt-2">
                    <div class="form-check form-switch mb-2">
                      <input
                        class="form-check-input"
                        type="checkbox"
                        id="notifyAutoEnabled"
                        v-model="notifyForm.is_enabled"
                      />
                      <label class="form-check-label small fw-bold" for="notifyAutoEnabled">
                        เปิดใช้งานส่งอัตโนมัติรายวัน (Task Scheduler / Cron)
                      </label>
                    </div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                      <label class="small text-muted text-nowrap">เวลาตั้งส่ง:</label>
                      <input type="time" class="form-control form-control-sm" style="max-width: 130px" v-model="notifyForm.notify_time" />
                    </div>
                    <div class="small mt-1" v-if="notifySchedulerStatus">
                      <span v-if="notifySchedulerStatus.registered" class="badge bg-success-subtle text-success border border-success-subtle">
                        <i class="bi bi-check-circle-fill me-1"></i>ตัวตั้งเวลา Windows ({{ notifySchedulerStatus.task_name }}) ทำงานทุก 1 นาที
                      </span>
                      <span v-else class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>ยังไม่ได้ลงทะเบียนตัวตั้งเวลา (รัน setup-daily-notify-task.ps1)
                      </span>
                    </div>
                    <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                      เมื่อแก้ไขเวลาล่วงหน้าแล้วกด <b>บันทึกการตั้งค่า</b> ระบบเบื้องหลังจะส่งให้อัตโนมัติทันทีเมื่อถึงเวลาที่กำหนด
                    </small>
                  </div>

                  <div v-if="notifyLastInfo.last_sent_at" class="alert alert-light border small mb-0 p-2">
                    <div class="fw-bold">ประวัติส่งล่าสุด:</div>
                    <div>เวลา: {{ notifyLastInfo.last_sent_at }}</div>
                    <div>
                      สถานะ:
                      <span :class="notifyLastInfo.last_status === 'success' ? 'text-success fw-bold' : 'text-danger fw-bold'">
                        {{ notifyLastInfo.last_status || '-' }}
                      </span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="modal-footer bg-white border-top d-flex justify-content-between">
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4" @click="closeNotifyModal">
            ปิด
          </button>
          <div class="d-flex gap-2">
            <button
              type="button"
              class="btn btn-outline-primary rounded-pill px-4 fw-bold"
              @click="saveNotifySettings"
              :disabled="notifySaving || notifySending"
            >
              <span v-if="notifySaving" class="spinner-border spinner-border-sm me-1"></span>
              <i v-else class="bi bi-save me-1"></i> บันทึกการตั้งค่า
            </button>
            <button
              type="button"
              class="btn btn-success rounded-pill px-4 fw-bold shadow-sm"
              @click="sendNotifyNow"
              :disabled="notifySending || notifySaving"
            >
              <span v-if="notifySending" class="spinner-border spinner-border-sm me-1"></span>
              <i v-else class="bi bi-send-fill me-1"></i> ส่งเข้า LINE ทันที
            </button>
          </div>
        </div>
      </div>
    </div>
    </div>

    <!-- Modal: Smart Auto-Schedule (OPD Card Only) -->
    <div v-if="showAutoScheduleModal" class="modal-backdrop fade show" style="z-index: 1055;"></div>
    <div
      v-if="showAutoScheduleModal"
      class="modal fade show d-block"
      tabindex="-1"
      style="z-index: 1056;"
      @click.self="showAutoScheduleModal = false"
    >
      <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
          <div class="modal-header border-0 text-white px-4 py-3" style="background: linear-gradient(135deg, #7b2ff7 0%, #5e00eb 55%, #3c099c 100%);">
            <div>
              <h5 class="modal-title fw-bold mb-0">
                <i class="bi bi-magic me-2"></i>จัดตารางเวรห้องบัตรล่วงหน้าอัตโนมัติ (OPD Card)
              </h5>
              <small class="text-white-50">
                วิเคราะห์ยอดเวรย้อนหลัง 3 เดือน + วันหยุดราชการ + จัดชุด ศุกร์-เสาร์-อาทิตย์ ให้คนเดียวกัน (บันทึกแล้วค่อยกด "คัดลอกไป IT" ได้ทันที)
              </small>
            </div>
            <button type="button" class="btn-close btn-close-white" @click="showAutoScheduleModal = false"></button>
          </div>

          <div class="modal-body p-4 bg-light">
            <!-- Controls Card -->
            <div class="card border-0 shadow-sm rounded-4 mb-3">
              <div class="card-body p-3">
                <div class="row g-3 align-items-end">
                  <div class="col-6 col-md-3">
                    <label class="form-label small fw-bold text-secondary mb-1">เดือน</label>
                    <select class="form-select form-select-sm" v-model.number="autoForm.month" @change="runAutoPreview(0)">
                      <option v-for="(m, i) in months" :key="'am-' + i" :value="i + 1">{{ m }}</option>
                    </select>
                  </div>
                  <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold text-secondary mb-1">ปี พ.ศ.</label>
                    <select class="form-select form-select-sm" v-model.number="autoForm.year" @change="runAutoPreview(0)">
                      <option v-for="y in autoYearOptions" :key="'ay-' + y" :value="y">{{ y + 543 }}</option>
                    </select>
                  </div>
                  <div class="col-md-7 d-flex flex-wrap gap-2 justify-content-md-end">
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold"
                      @click="showAutoUnavail = !showAutoUnavail"
                    >
                      <i class="bi bi-calendar-x me-1"></i>ระบุวันไม่สะดวก
                    </button>
                    <button
                      type="button"
                      class="btn btn-sm btn-purple text-white rounded-pill px-3 fw-semibold"
                      @click="runAutoPreview(autoForm.seed + 1)"
                      :disabled="autoLoading"
                    >
                      <span v-if="autoLoading" class="spinner-border spinner-border-sm me-1"></span>
                      <i v-else class="bi bi-shuffle me-1"></i>จัดใหม่ / สุ่มใหม่
                    </button>
                  </div>
                </div>

                <!-- Rule Checkboxes -->
                <div class="d-flex flex-wrap gap-3 mt-3 pt-2 border-top small">
                  <label class="form-check-label d-inline-flex align-items-center gap-1 cursor-pointer fw-semibold text-purple">
                    <input class="form-check-input mt-0" type="checkbox" v-model="autoForm.bundle_fri_weekend" @change="runAutoPreview(0)" />
                    <span>จัดชุด ศุกร์-เสาร์-อาทิตย์ ให้คนเดียวกัน</span>
                  </label>
                  <label class="form-check-label d-inline-flex align-items-center gap-1 cursor-pointer fw-semibold text-purple">
                    <input class="form-check-input mt-0" type="checkbox" v-model="autoForm.no_weekday_before_weekend" @change="runAutoPreview(0)" />
                    <span>ขึ้นชุด ศ.-ส.-อา. แล้ว จ.-พฤ. สัปดาห์นั้นไม่มีเวร</span>
                  </label>
                  <label class="form-check-label d-inline-flex align-items-center gap-1 cursor-pointer">
                    <input class="form-check-input mt-0" type="checkbox" v-model="autoForm.balance_history" @change="runAutoPreview(0)" />
                    <span>เกลี่ยยอดจากประวัติ 3 เดือนล่าสุด</span>
                  </label>
                  <label class="form-check-label d-inline-flex align-items-center gap-1 cursor-pointer">
                    <input class="form-check-input mt-0" type="checkbox" v-model="autoForm.balance_holidays" @change="runAutoPreview(0)" />
                    <span>เกลี่ยวันหยุดให้เท่ากัน</span>
                  </label>
                  <label class="form-check-label d-inline-flex align-items-center gap-1 cursor-pointer">
                    <input class="form-check-input mt-0" type="checkbox" v-model="autoForm.no_consecutive" @change="runAutoPreview(0)" />
                    <span>ห้ามขึ้นเวรติดกัน (ยกเว้นชุด ศ.-ส.-อา.)</span>
                  </label>
                </div>

                <!-- Weekend Primary Staff Selector -->
                <div v-if="autoStaffList.length > 0" class="mt-2 pt-2 border-top small d-flex flex-wrap align-items-center gap-2">
                  <span class="fw-bold text-secondary">
                    <i class="bi bi-people-fill text-purple me-1"></i>กลุ่มหลักขึ้นเวร ส.-อา. (ชุด ศ.-ส.-อา.):
                  </span>
                  <label
                    v-for="st in autoStaffList"
                    :key="'wp-' + st.name"
                    class="badge rounded-pill px-2 py-1 border cursor-pointer d-inline-flex align-items-center gap-1"
                    :class="autoForm.weekend_primary_staff.includes(st.name) ? 'bg-purple text-white border-purple' : 'bg-white text-secondary'"
                  >
                    <input
                      type="checkbox"
                      class="form-check-input m-0"
                      style="width: 12px; height: 12px;"
                      :value="st.name"
                      v-model="autoForm.weekend_primary_staff"
                      @change="runAutoPreview(0)"
                    />
                    <span>{{ st.name }}</span>
                  </label>
                </div>

                <!-- Fixed Weekday per Staff Selector -->
                <div v-if="autoStaffList.length > 0" class="mt-2 pt-2 border-top small">
                  <div class="fw-bold text-secondary mb-2">
                    <i class="bi bi-calendar-week text-purple me-1"></i>กำหนดวันประจำสัปดาห์ (จ.-พฤ.) — คนที่เลือก "สุ่มอัตโนมัติ" จะช่วยลงวันว่างให้อัตโนมัติ:
                  </div>
                  <div class="row g-2">
                    <div v-for="st in autoStaffList" :key="'fd-' + st.name" class="col-md-4">
                      <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white text-truncate fw-semibold" style="max-width: 150px;" :title="st.name">
                          {{ st.name }}
                        </span>
                        <select
                          class="form-select"
                          :value="autoForm.fixed_weekdays[st.name] || 0"
                          @change="onFixedWeekdayChange(st.name, $event.target.value)"
                        >
                          <option :value="0">สุ่มอัตโนมัติ</option>
                          <option :value="1">วันจันทร์</option>
                          <option :value="2">วันอังคาร</option>
                          <option :value="3">วันพุธ</option>
                          <option :value="4">วันพฤหัสบดี</option>
                        </select>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Optional Unavailable Days per Staff -->
                <div v-if="showAutoUnavail && autoStaffList.length > 0" class="mt-3 pt-3 border-top">
                  <div class="small fw-bold text-secondary mb-2">
                    ระบุวันที่ไม่สะดวกขึ้นเวร (คั่นด้วยเครื่องหมายจุลภาค เช่น <code>1, 14, 15</code>) แล้วกด "จัดใหม่ / สุ่มใหม่"
                  </div>
                  <div class="row g-2">
                    <div v-for="st in autoStaffList" :key="'unav-' + st.name" class="col-md-4">
                      <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white text-truncate" style="max-width: 150px;" :title="st.name">
                          {{ st.name }}
                        </span>
                        <input
                          type="text"
                          class="form-control"
                          v-model="autoForm.unavailable[st.name]"
                          placeholder="เช่น 5, 12, 13"
                          @change="runAutoPreview(0)"
                        />
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Warning if existing duties exist -->
            <div
              v-if="autoExistingWarning"
              class="alert alert-warning py-2 px-3 small rounded-3 d-flex align-items-center gap-2 mb-3"
            >
              <i class="bi bi-exclamation-triangle-fill"></i>
              <span>{{ autoExistingWarning }}</span>
            </div>

            <div v-if="autoLoading" class="text-center py-5 text-muted">
              <div class="spinner-border text-purple mb-2"></div>
              <div class="small">กำลังวิเคราะห์ประวัติตารางเวรและคำนวณการจัดเวร...</div>
            </div>

            <div v-else-if="autoPreviewDays.length > 0" class="row g-3">
              <!-- Fairness Summary Table -->
              <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                  <div class="card-header bg-white border-bottom py-2 px-3 fw-bold small text-purple">
                    <i class="bi bi-bar-chart-fill me-1"></i>สรุปความยุติธรรมรายบุคคล (ปรับแก้รายวันได้)
                  </div>
                  <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                      <thead class="table-light text-secondary">
                        <tr>
                          <th class="ps-3">ชื่อ - สกุล</th>
                          <th class="text-center">3 เดือนก่อน</th>
                          <th class="text-center">ธรรมดา</th>
                          <th class="text-center">วันหยุด</th>
                          <th class="text-center">รวม</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr v-for="row in liveAutoSummary" :key="'sum-' + row.name">
                          <td class="ps-3 fw-semibold text-dark">{{ row.name }}</td>
                          <td class="text-center text-muted">{{ row.hist_total }}</td>
                          <td class="text-center">{{ row.month_weekday }}</td>
                          <td class="text-center text-danger fw-semibold">{{ row.month_holiday }}</td>
                          <td class="text-center">
                            <span class="badge bg-purple text-white rounded-pill px-2">{{ row.month_total }}</span>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                  <div v-if="autoPrevLastPerson" class="card-footer bg-white small text-muted py-2 px-3">
                    <i class="bi bi-info-circle me-1 text-purple"></i>
                    วันสุดท้ายของเดือนก่อนหน้า: <strong>{{ autoPrevLastPerson }}</strong> (หลบวันที่ 1 ให้อัตโนมัติ)
                  </div>
                </div>
              </div>

              <!-- Day-by-Day Editable Preview -->
              <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4">
                  <div class="card-header bg-white border-bottom py-2 px-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold small text-purple">
                      <i class="bi bi-calendar3 me-1"></i>
                      ตัวอย่างตารางเวร {{ months[autoForm.month - 1] }} {{ autoForm.year + 543 }} ({{ autoPreviewDays.length }} วัน)
                    </span>
                    <small class="text-muted">เปลี่ยนชื่อรายวันได้ทันที</small>
                  </div>
                  <div class="table-responsive" style="max-height: 410px; overflow-y: auto;">
                    <table class="table table-sm table-hover align-middle mb-0 small">
                      <thead class="table-light text-secondary sticky-top">
                        <tr>
                          <th class="ps-3 text-center" style="width: 52px;">วันที่</th>
                          <th class="text-center" style="width: 55px;">วัน</th>
                          <th>ผู้ขึ้นเวร</th>
                          <th>หมายเหตุ</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr
                          v-for="item in autoPreviewDays"
                          :key="'ad-' + item.day"
                          :class="{ 'table-danger bg-opacity-25': item.is_holiday, 'table-warning bg-opacity-25': !item.is_holiday && item.is_weekend }"
                        >
                          <td class="ps-3 text-center fw-bold">{{ item.day }}</td>
                          <td class="text-center" :class="{ 'text-danger fw-bold': item.is_off_day }">
                            {{ item.dow_short }}
                          </td>
                          <td>
                            <select
                              class="form-select form-select-sm"
                              :value="item.employee_name"
                              @change="onAutoDayStaffChange(item, $event.target.value)"
                            >
                              <option v-for="st in autoStaffList" :key="'opt-' + st.name" :value="st.name">
                                {{ st.name }}
                              </option>
                            </select>
                          </td>
                          <td class="small text-muted">
                            <span v-if="item.holiday_name" class="badge bg-danger-subtle text-danger me-1">{{ item.holiday_name }}</span>
                            <span v-if="item.block_label" class="badge bg-purple-subtle text-purple border border-purple-subtle me-1">{{ item.block_label }}</span>
                            <span v-else-if="!item.holiday_name && item.is_weekend" class="badge bg-warning-subtle text-warning-emphasis">วันหยุด ส.-อา.</span>
                            <span v-else-if="!item.holiday_name">วันทำการ</span>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="modal-footer bg-white border-top px-4 py-3 d-flex justify-content-between">
            <small class="text-muted">
              <i class="bi bi-shield-check text-purple me-1"></i>
              ยังไม่ได้บันทึกจนกว่าคุณจะกดปุ่ม "บันทึกตารางเวรลงระบบ"
            </small>
            <div class="d-flex gap-2">
              <button type="button" class="btn btn-light rounded-pill px-4 border" @click="showAutoScheduleModal = false" :disabled="autoSaving">
                ยกเลิก
              </button>
              <button
                type="button"
                class="btn btn-purple text-white rounded-pill px-4 fw-bold shadow-sm"
                @click="applyAutoSchedule"
                :disabled="autoSaving || autoPreviewDays.length === 0"
              >
                <span v-if="autoSaving" class="spinner-border spinner-border-sm me-2"></span>
                <i v-else class="bi bi-check2-circle me-1"></i>
                {{ autoSaving ? 'กำลังบันทึก...' : 'บันทึกตารางเวรลงระบบ' }}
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
import LeaveCalendar from './leave/LeaveCalendar.vue';

export default {
  name: 'ScheduleViewFull',
  components: {
    LeaveCalendar
  },
  data() {
    return {
      hasAccess: false,
      currentTab: 'card',
      viewStyle: 'matrix',
      matrixBrush: 0,
      tabEmployees: [],
      tabDuties: [],
      monthHolidays: {},
      savingCellKey: '',
      showEmployeesModal: false,
      savingEmpId: null,
      addingEmp: false,
      newEmpForm: {
        name: '',
        position: '',
        rate_holiday: 690,
        rate_weekday: 345,
        rate_holiday_special: 650,
        rate_weekday_special: 325
      },
      copyingToIt: false,
      showAutoScheduleModal: false,
      showAutoUnavail: false,
      autoLoading: false,
      autoSaving: false,
      autoForm: {
        year: new Date().getFullYear(),
        month: new Date().getMonth() + 1,
        target: 'card',
        bundle_fri_weekend: true,
        no_weekday_before_weekend: true,
        weekend_primary_staff: [
          'นายศราวุฒิ แสนโท',
          'น.ส.ลัดดา จันนวล',
          'นายสุริยา จันทรา',
          'นายยุทธชัย ภูมิลา'
        ],
        fixed_weekdays: {
          'นายยุทธชัย ภูมิลา': 1,
          'น.ส.ลัดดา จันนวล': 2,
          'นายศราวุฒิ แสนโท': 3,
          'นายสุริยา จันทรา': 4
        },
        balance_history: true,
        balance_holidays: true,
        no_consecutive: true,
        seed: 0,
        unavailable: {}
      },
      autoStaffList: [],
      autoBaseSummary: [],
      autoPreviewDays: [],
      autoPrevLastPerson: '',
      autoExistingCounts: { opd: 0, it: 0 },
      lockStateTick: 0,
      selectedMonth: new Date().getMonth() + 1,
      currentYear: new Date().getFullYear(),
      weekDays: ['อา.', 'จ.', 'อ.', 'พ.', 'พฤ.', 'ศ.', 'ส.'],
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
      rawScheduleData: [],
      contacts: [],
      // For Add Time Modal
      showScanModal: false,
      showScanStaffDropdown: false,
      scanMonth: new Date().getMonth() + 1,
      scanYear: new Date().getFullYear(),
      isScanMonthLoading: false,
      scanMonthLogs: [],
      scanMonthRows: [],
      scanOnlyMissing: false,
      staffList: [],
      searchQuery: '',
      scanForm: {
        target_user_id: '',
        entries: []
      },
      // Process Modal
      showProcessModal: false,
      processForm: {
        month: new Date().getMonth() + 1,
        year: new Date().getFullYear()
      },
      // Check Time Feature
      showCheckTimeModal: false,
      checkTimeUserId: '',
      checkTimeMonth: new Date().getMonth() + 1,
      checkTimeYear: new Date().getFullYear(),
      checkTimeLogs: [],
      showCheckTimeDropdown: false,
      checkTimeTypeFilter: 'all',
      isCheckTimeLoading: false,
      workingDaysList: [],
      isLoadingWorkingDays: false,
      showWorkingDaysModal: false,
      workingDaysForm: {
        month: new Date().getMonth() + 1,
        year: new Date().getFullYear()
      },
      checkTimeSearch: '',
      // Daily MOPH Notify Modal
      showNotifyModal: false,
      notifyLoading: false,
      notifySaving: false,
      notifySending: false,
      notifyTargetDate: new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().split('T')[0],
      notifyPreview: null,
      notifyDepartments: [],
      notifyChannels: [],
      notifySchedulerStatus: null,
      notifyDeptPreset: 'default',
      notifySelectedDeptIds: ['14', '27'],
      notifyLastInfo: {
        last_sent_date: null,
        last_sent_at: null,
        last_status: null
      },
      notifyForm: {
        channel_mode: 'it',
        dept_ids: '14,27',
        include_unapproved: true,
        notify_time: '07:30',
        is_enabled: true
      }
    };
  },
  computed: {
    filteredStaffList() {
      if (!this.searchQuery) return this.staffList;
      const lower = this.searchQuery.toLowerCase();
      return this.staffList.filter((s) => s.FULLNAME.toLowerCase().includes(lower));
    },
    filteredCheckTimeStaffList() {
      if (!this.checkTimeSearch) return this.staffList;
      const lower = this.checkTimeSearch.toLowerCase();
      return this.staffList.filter((s) => s.FULLNAME.toLowerCase().includes(lower));
    },
    getSelectedCheckTimeStaffName() {
      const found = this.staffList.find((s) => String(s.ID) === String(this.checkTimeUserId));
      return found ? found.FULLNAME : '';
    },
    filteredCheckTimeLogs() {
      if (this.checkTimeTypeFilter === 'all') return this.checkTimeLogs || [];
      return (this.checkTimeLogs || []).filter((l) => l.type === this.checkTimeTypeFilter);
    },
    getSelectedStaffName() {
      const found = this.staffList.find((s) => s.ID === this.scanForm.target_user_id);
      return found ? found.FULLNAME : '';
    },
    displayedScanMonthRows() {
      if (!this.scanOnlyMissing) return this.scanMonthRows || [];
      return (this.scanMonthRows || []).filter((r) => !r.hasIn || !r.hasOut || r.addInTime || r.addOutTime);
    },
    missingScanDaysCount() {
      return (this.scanMonthRows || []).filter((r) => !r.hasIn || !r.hasOut).length;
    },
    pendingScanCount() {
      let cnt = 0;
      for (const r of this.scanMonthRows || []) {
        if (r.addInTime) cnt++;
        if (r.addOutTime) cnt++;
      }
      return cnt;
    },
    currentTabName() {
      if (this.currentTab === 'it') return 'IT Support';
      if (this.currentTab === 'claim') return 'งานประกัน/เบิกเครม';
      return 'ห้องบัตร';
    },
    matrixDays() {
      const count = new Date(this.currentYear, this.selectedMonth, 0).getDate();
      return Array.from({ length: count }, (_, i) => i + 1);
    },
    autoYearOptions() {
      const y = new Date().getFullYear();
      return [y - 1, y, y + 1, y + 2];
    },
    autoExistingWarning() {
      const { opd } = this.autoExistingCounts || { opd: 0 };
      if (opd > 0) {
        return `ตารางเวรห้องบัตรเดือนนี้มีข้อมูลอยู่แล้ว ${opd} วัน — หากกดบันทึก ระบบจะแทนที่ข้อมูลเดิม (ไม่กระทบตาราง IT จนกว่าคุณจะกดปุ่ม "คัดลอกไป IT")`;
      }
      return '';
    },
    liveAutoSummary() {
      const counts = {};
      for (const s of this.autoBaseSummary) {
        counts[s.name] = {
          ...s,
          month_weekday: 0,
          month_holiday: 0,
          month_total: 0
        };
      }
      for (const d of this.autoPreviewDays) {
        if (!counts[d.employee_name]) continue;
        counts[d.employee_name].month_total++;
        if (d.is_off_day) counts[d.employee_name].month_holiday++;
        else counts[d.employee_name].month_weekday++;
      }
      return Object.values(counts);
    },
    isMatrixLocked() {
      void this.lockStateTick;
      try {
        return (
          localStorage.getItem(
            `manager_schedule_locked_${this.currentTab}_${this.currentYear}_${this.selectedMonth}`
          ) === '1'
        );
      } catch {
        return false;
      }
    },
    calendarDays() {
      const year = this.currentYear;
      const monthIndex = this.selectedMonth - 1;
      const firstDayOfMonth = new Date(year, monthIndex, 1);
      const lastDayOfMonth = new Date(year, monthIndex + 1, 0);
      const daysInMonth = lastDayOfMonth.getDate();
      const startDayOfWeek = firstDayOfMonth.getDay();

      const days = [];
      const prevMonthLastDay = new Date(year, monthIndex, 0).getDate();
      for (let i = startDayOfWeek - 1; i >= 0; i--) {
        days.push({ day: prevMonthLastDay - i, isCurrentMonth: false, isToday: false });
      }

      const today = new Date();
      const isCurrentMonthActual = today.getMonth() === monthIndex && today.getFullYear() === year;
      for (let i = 1; i <= daysInMonth; i++) {
        days.push({
          day: i,
          isCurrentMonth: true,
          isToday: isCurrentMonthActual && i === today.getDate()
        });
      }

      const remainingCells = 42 - days.length;
      for (let i = 1; i <= remainingCells; i++) {
        days.push({ day: i, isCurrentMonth: false, isToday: false });
      }
      return days;
    }
  },

  watch: {
    filteredCheckTimeStaffList(newVal) {
      if (newVal.length === 1) {
        this.checkTimeUserId = newVal[0].ID;
      }
    }
  },
  methods: {
    // --- ฟังก์ชัน Logout ---
    goHome() {
      this.$router.push('/home-backoffice');
    },
    async logout() {
      const result = await Swal.fire({
        icon: 'question',
        title: 'ยืนยันการออกจากระบบ',
        text: 'คุณต้องการออกจากระบบใช่หรือไม่?',
        showCancelButton: true,
        confirmButtonText: '<i class="bi bi-box-arrow-right me-1"></i> ออกจากระบบ',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        reverseButtons: true
      });
      if (result.isConfirmed) {
        localStorage.removeItem('user_token'); // ล้าง Token
        await Swal.fire({
          icon: 'success',
          title: 'ออกจากระบบเรียบร้อยแล้ว',
          timer: 1000,
          showConfirmButton: false
        });
        this.$router.push('/login'); // กลับหน้า Login
      }
    },

    switchTab(tabName) {
      if (this.currentTab === tabName) return;
      this.currentTab = tabName;
      this.rawScheduleData = [];
      this.contacts = [];
      this.fetchSchedule();
    },

    getTabConfig() {
      if (this.currentTab === 'it') {
        return {
          scheduleUrl: '/api-digital/duties/get-schedule.php',
          crudUrl: '/api-digital/duties/crud_duties_it.php',
          addUrl: '/api-digital/duties/add_duties.php',
          empField: 'employee_id'
        };
      }
      if (this.currentTab === 'claim') {
        return {
          scheduleUrl: '/api-digital/duties_claim/get-schedule-claim.php',
          crudUrl: '/api-digital/duties_claim/crud_duties_claim.php',
          addUrl: '/api-digital/duties_claim/add_duties_claim.php',
          empField: 'employees_claim_id'
        };
      }
      return {
        scheduleUrl: '/api-digital/duties_opdcard/get-schedule-opdcard.php',
        crudUrl: '/api-digital/duties_opdcard/crud_duties_opdcard.php',
        addUrl: '/api-digital/duties_opdcard/add_duties_opdcard.php',
        empField: 'employees_opdcard_id'
      };
    },

    // --- ใช้ Axios เพื่อดึงข้อมูล ---
    async fetchSchedule() {
      if (this.currentTab === 'leave') return;
      try {
        const cfg = this.getTabConfig();
        const token = localStorage.getItem('user_token');
        const headers = { Authorization: `Bearer ${token}` };

        const [schedRes, empRes, dutiesRes, holidayRes] = await Promise.all([
          axios.get(cfg.scheduleUrl, {
            params: { year: this.currentYear, month: this.selectedMonth },
            headers
          }),
          axios.get(`${cfg.crudUrl}?action=getEmployees`, { headers }).catch(() => ({ data: [] })),
          axios
            .get(`${cfg.crudUrl}?action=getDuties&month=${this.selectedMonth}&year=${this.currentYear}`, {
              headers
            })
            .catch(() => ({ data: [] })),
          axios
            .get('/api-digital/duties/get_holidays.php', {
              params: { year: this.currentYear, month: this.selectedMonth }
            })
            .catch(() => ({ data: null }))
        ]);

        if (schedRes.data && schedRes.data.data) {
          this.rawScheduleData = schedRes.data.data;
          this.contacts = this.extractContacts(schedRes.data.data);
        } else {
          this.rawScheduleData = [];
          this.contacts = [];
        }

        const empList = Array.isArray(empRes.data) ? empRes.data : [];
        const phoneByName = new Map(
          (this.rawScheduleData || []).map((p) => [String(p.name || '').trim(), p.phone || ''])
        );
        this.tabEmployees = this.applySavedEmployeeOrder(
          empList.map((e) => ({
            ...e,
            phone: e.phone || phoneByName.get(String(e.name || '').trim()) || ''
          }))
        );
        this.syncContactsFromEmployees();
        this.tabDuties = Array.isArray(dutiesRes.data) ? dutiesRes.data : [];
        this.monthHolidays =
          holidayRes.data?.status === 'success' && holidayRes.data.data ? holidayRes.data.data : {};
      } catch (error) {
        console.error('Fetch Error:', error);
        // ถ้า Unauthorized (401) ให้ Logout ทันที
        if (error.response && error.response.status === 401) {
          this.logout();
        }
      }
    },

    getThaiWeekdayShort(day) {
      const names = ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'];
      const wd = new Date(this.currentYear, this.selectedMonth - 1, day).getDay();
      return names[wd];
    },

    isMatrixWeekend(day) {
      const wd = new Date(this.currentYear, this.selectedMonth - 1, day).getDay();
      return wd === 0 || wd === 6;
    },

    getHolidayName(day) {
      return this.monthHolidays?.[String(day)] || '';
    },

    isMatrixHoliday(day) {
      return Boolean(this.monthHolidays?.[String(day)]);
    },

    isMatrixHolidayOrWeekend(day) {
      return this.isMatrixWeekend(day) || this.isMatrixHoliday(day);
    },

    isMatrixToday(day) {
      const today = new Date();
      return (
        day === today.getDate() &&
        this.selectedMonth === today.getMonth() + 1 &&
        this.currentYear === today.getFullYear()
      );
    },

    formatIsoDate(day) {
      const mm = String(this.selectedMonth).padStart(2, '0');
      const dd = String(day).padStart(2, '0');
      return `${this.currentYear}-${mm}-${dd}`;
    },

    getDutyRecord(emp, day) {
      const iso = this.formatIsoDate(day);
      return this.tabDuties.find(
        (d) => String(d.employee_id) === String(emp.id) && String(d.date) === iso
      );
    },

    getMatrixCellBadge(emp, day) {
      const rec = this.getDutyRecord(emp, day);
      if (rec) {
        const sp = Number(rec.is_special || 0);
        if (sp === 2) {
          return { label: '2x', cls: 'bg-danger text-white', title: 'เรทวันหยุด 2 เท่า' };
        }
        if (sp === 1) {
          return { label: 'พ', cls: 'bg-warning text-dark', title: 'เรทวันหยุดพิเศษ' };
        }
        return { label: 'X', cls: 'bg-primary text-white', title: 'เวรปกติ' };
      }
      const person = (this.rawScheduleData || []).find(
        (p) => String(p.name || '').trim() === String(emp.name || '').trim()
      );
      const val = person?.[`d${day}`];
      if (val && String(val).trim() !== '') {
        return { label: 'X', cls: 'bg-primary text-white', title: String(val) };
      }
      return null;
    },

    countEmployeeShifts(emp) {
      let count = 0;
      for (const d of this.matrixDays) {
        if (this.getMatrixCellBadge(emp, d)) count++;
      }
      return count;
    },

    applySavedEmployeeOrder(list) {
      try {
        const raw = localStorage.getItem(`manager_schedule_emp_order_${this.currentTab}`);
        if (!raw) return list;
        const order = JSON.parse(raw);
        if (!Array.isArray(order) || order.length === 0) return list;
        const rank = new Map(order.map((id, idx) => [String(id), idx]));
        return [...list].sort((a, b) => {
          const ra = rank.has(String(a.id)) ? rank.get(String(a.id)) : 99999;
          const rb = rank.has(String(b.id)) ? rank.get(String(b.id)) : 99999;
          return ra - rb;
        });
      } catch {
        return list;
      }
    },

    syncContactsFromEmployees() {
      const list = (this.tabEmployees || [])
        .filter((e) => e.phone)
        .map((e) => ({ name: e.name, phone: e.phone }));
      if (list.length > 0) {
        this.contacts = list;
      }
    },

    openAutoScheduleModal() {
      this.autoForm.year = this.currentYear;
      this.autoForm.month = this.selectedMonth;
      this.autoForm.target = 'card';
      this.autoForm.seed = 0;
      this.showAutoUnavail = false;
      this.showAutoScheduleModal = true;
      this.runAutoPreview(0);
    },

    async runAutoPreview(newSeed = 0) {
      this.autoForm.seed = newSeed;
      this.autoLoading = true;
      try {
        const res = await axios.post('/api-digital/duties/auto_schedule.php', {
          action: 'preview',
          year: this.autoForm.year,
          month: this.autoForm.month,
          target: 'card',
          bundle_fri_weekend: this.autoForm.bundle_fri_weekend,
          no_weekday_before_weekend: this.autoForm.no_weekday_before_weekend,
          weekend_primary_staff: this.autoForm.weekend_primary_staff,
          fixed_weekdays: this.autoForm.fixed_weekdays,
          balance_history: this.autoForm.balance_history,
          balance_holidays: this.autoForm.balance_holidays,
          no_consecutive: this.autoForm.no_consecutive,
          seed: this.autoForm.seed,
          unavailable: this.autoForm.unavailable
        });
        if (res.data?.status === 'success') {
          this.autoStaffList = res.data.staff_list || [];
          this.autoBaseSummary = res.data.summary || [];
          this.autoPreviewDays = res.data.days || [];
          this.autoPrevLastPerson = res.data.prev_month_last_person || '';
          this.autoExistingCounts = res.data.existing_counts || { opd: 0 };
        } else {
          Swal.fire('ไม่สามารถคำนวณได้', res.data?.message || 'เกิดข้อผิดพลาด', 'warning');
        }
      } catch (err) {
        Swal.fire('ข้อผิดพลาด', err?.response?.data?.message || 'ไม่สามารถเชื่อมต่อระบบจัดเวรอัตโนมัติได้', 'error');
      } finally {
        this.autoLoading = false;
      }
    },

    onFixedWeekdayChange(staffName, val) {
      const dow = Number(val);
      if (dow >= 1 && dow <= 4) {
        this.autoForm.fixed_weekdays = { ...this.autoForm.fixed_weekdays, [staffName]: dow };
      } else {
        const next = { ...this.autoForm.fixed_weekdays };
        delete next[staffName];
        this.autoForm.fixed_weekdays = next;
      }
      this.runAutoPreview(0);
    },

    onAutoDayStaffChange(dayItem, newName) {
      const staff = this.autoStaffList.find((s) => s.name === newName);
      if (!staff) return;
      dayItem.employee_name = staff.name;
      dayItem.opd_id = staff.opd_id;
    },

    async applyAutoSchedule() {
      const conf = await Swal.fire({
        title: 'ยืนยันบันทึกตารางเวรห้องบัตร?',
        text: `ต้องการบันทึกตารางเวรห้องบัตรประจำเดือน ${this.months[this.autoForm.month - 1]} ${this.autoForm.year + 543} ใช่หรือไม่? (หลังบันทึกสามารถกด "คัดลอกไป IT" ได้ทันที)`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#6a00f4',
        confirmButtonText: 'ยืนยันบันทึก',
        cancelButtonText: 'ยกเลิก'
      });
      if (!conf.isConfirmed) return;

      this.autoSaving = true;
      try {
        const res = await axios.post('/api-digital/duties/auto_schedule.php', {
          action: 'apply',
          year: this.autoForm.year,
          month: this.autoForm.month,
          target: 'card',
          assignments: this.autoPreviewDays
        });
        if (res.data?.status === 'success') {
          this.showAutoScheduleModal = false;
          this.currentYear = this.autoForm.year;
          this.selectedMonth = this.autoForm.month;
          await this.fetchSchedule();
          Swal.fire({
            icon: 'success',
            title: 'บันทึกตารางเวรห้องบัตรเรียบร้อยแล้ว',
            text: `บันทึกข้อมูลเดือน ${this.months[this.autoForm.month - 1]} ${this.autoForm.year + 543} สำเร็จ`,
            timer: 1800,
            showConfirmButton: false
          });
        } else {
          Swal.fire('บันทึกไม่สำเร็จ', res.data?.message || 'เกิดข้อผิดพลาด', 'error');
        }
      } catch (err) {
        Swal.fire('ข้อผิดพลาด', err?.response?.data?.message || 'ไม่สามารถบันทึกตารางเวรได้', 'error');
      } finally {
        this.autoSaving = false;
      }
    },

    async copyOpdToIt() {
      const conf = await Swal.fire({
        title: 'คัดลอกตารางเวรห้องบัตร → IT?',
        text: `ต้องการคัดลอกตารางเวรจาก "ห้องบัตร" ประจำเดือน ${this.months[this.selectedMonth - 1]} ${this.currentYear + 543} ไปยัง "ตารางเวร IT" ใช่หรือไม่? (ข้อมูลเวร IT เดือนนี้จะถูกแทนที่ทั้งหมด)`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#6f42c1',
        confirmButtonText: 'ยืนยันคัดลอก',
        cancelButtonText: 'ยกเลิก'
      });
      if (!conf.isConfirmed) return;

      this.copyingToIt = true;
      try {
        const token = localStorage.getItem('user_token');
        const res = await axios.post(
          '/api-digital/duties/copy-schedule-from-opd.php',
          { month: this.selectedMonth, year: this.currentYear },
          { headers: { Authorization: `Bearer ${token}` } }
        );
        if (res.data?.status === 'success') {
          Swal.fire({
            icon: 'success',
            title: 'คัดลอกเรียบร้อย',
            text: res.data.message || 'คัดลอกตารางเวรไป IT เรียบร้อยแล้ว',
            timer: 1600,
            showConfirmButton: false
          });
          if (this.currentTab === 'it') {
            await this.fetchSchedule();
          }
        } else {
          Swal.fire('ไม่สำเร็จ', res.data?.message || 'ไม่สามารถคัดลอกได้', 'error');
        }
      } catch (err) {
        console.error('copyOpdToIt error:', err);
        Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
      } finally {
        this.copyingToIt = false;
      }
    },

    toggleMatrixLock() {
      const key = `manager_schedule_locked_${this.currentTab}_${this.currentYear}_${this.selectedMonth}`;
      try {
        if (this.isMatrixLocked) {
          localStorage.removeItem(key);
        } else {
          localStorage.setItem(key, '1');
        }
      } catch {
        // ignore
      }
      this.lockStateTick++;
    },

    moveEmployeeOrder(index, direction) {
      if (this.isMatrixLocked) return;
      const target = index + direction;
      if (target < 0 || target >= this.tabEmployees.length) return;
      const arr = [...this.tabEmployees];
      const [moved] = arr.splice(index, 1);
      arr.splice(target, 0, moved);
      this.tabEmployees = arr;
      this.syncContactsFromEmployees();
      try {
        localStorage.setItem(
          `manager_schedule_emp_order_${this.currentTab}`,
          JSON.stringify(arr.map((e) => e.id))
        );
      } catch {
        // ignore storage errors
      }
    },

    async openEmployeesModal() {
      this.showEmployeesModal = true;
      const cfg = this.getTabConfig();
      const token = localStorage.getItem('user_token');
      try {
        const res = await axios.get(`${cfg.crudUrl}?action=getEmployees`, {
          headers: { Authorization: `Bearer ${token}` }
        });
        if (Array.isArray(res.data)) {
          this.tabEmployees = this.applySavedEmployeeOrder(res.data);
          this.syncContactsFromEmployees();
        }
      } catch (e) {
        console.error('openEmployeesModal error:', e);
      }
    },

    async saveEmployee(emp) {
      const cfg = this.getTabConfig();
      this.savingEmpId = emp.id;
      try {
        const res = await axios.post(`${cfg.crudUrl}?action=updateEmployee`, emp);
        if (res.data?.message === 'Update employee successful') {
          Swal.fire({
            icon: 'success',
            title: 'บันทึกข้อมูลพนักงานเรียบร้อย',
            timer: 1300,
            showConfirmButton: false
          });
        } else {
          Swal.fire('เกิดข้อผิดพลาด', res.data?.message || 'ไม่สามารถบันทึกข้อมูลได้', 'error');
        }
      } catch (e) {
        console.error('saveEmployee error:', e);
        Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
      } finally {
        this.savingEmpId = null;
      }
    },

    async addEmployee() {
      const name = (this.newEmpForm.name || '').trim();
      if (!name) return;
      const cfg = this.getTabConfig();
      this.addingEmp = true;
      try {
        const res = await axios.post(`${cfg.crudUrl}?action=addEmployee`, {
          ...this.newEmpForm,
          name
        });
        if (res.data?.status === 'success') {
          this.newEmpForm.name = '';
          this.newEmpForm.position = '';
          await Promise.all([this.openEmployeesModal(), this.fetchSchedule()]);
          Swal.fire({ icon: 'success', title: 'เพิ่มพนักงานเรียบร้อย', timer: 1200, showConfirmButton: false });
        } else {
          Swal.fire('เกิดข้อผิดพลาด', res.data?.message || 'ไม่สามารถเพิ่มพนักงานได้', 'error');
        }
      } catch (e) {
        console.error('addEmployee error:', e);
        Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
      } finally {
        this.addingEmp = false;
      }
    },

    async deleteEmployee(emp) {
      const conf = await Swal.fire({
        title: `ลบ "${emp.name}" ออกจากการขึ้นเวร?`,
        text: 'ประวัติการขึ้นเวรในเดือนที่ผ่านมาจะยังคงอยู่ครบถ้วน',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'ลบออก',
        cancelButtonText: 'ยกเลิก'
      });
      if (!conf.isConfirmed) return;

      const cfg = this.getTabConfig();
      this.savingEmpId = emp.id;
      try {
        const res = await axios.post(`${cfg.crudUrl}?action=deleteEmployee`, { id: emp.id });
        if (res.data?.status === 'success') {
          await Promise.all([this.openEmployeesModal(), this.fetchSchedule()]);
          Swal.fire({ icon: 'success', title: 'ลบพนักงานออกเรียบร้อย', timer: 1200, showConfirmButton: false });
        } else {
          Swal.fire('เกิดข้อผิดพลาด', res.data?.message || 'ไม่สามารถลบพนักงานได้', 'error');
        }
      } catch (e) {
        console.error('deleteEmployee error:', e);
        Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
      } finally {
        this.savingEmpId = null;
      }
    },

    async toggleMatrixCell(emp, day) {
      if (this.isMatrixLocked) return;
      const key = `${emp.id}-${day}`;
      if (this.savingCellKey === key) return;
      this.savingCellKey = key;

      const cfg = this.getTabConfig();
      const iso = this.formatIsoDate(day);
      const existing = this.getDutyRecord(emp, day);

      try {
        if (this.matrixBrush === 'eraser') {
          if (existing?.id) {
            await axios.post(`${cfg.crudUrl}?action=deleteDuty`, { id: existing.id });
          }
        } else {
          const targetSpecial = Number(this.matrixBrush);
          if (existing?.id) {
            if (Number(existing.is_special || 0) === targetSpecial) {
              await axios.post(`${cfg.crudUrl}?action=deleteDuty`, { id: existing.id });
            } else {
              await axios.post(`${cfg.crudUrl}?action=updateDuty`, {
                ...existing,
                date: iso,
                employee_id: emp.id,
                is_special: targetSpecial
              });
            }
          } else {
            await axios.post(cfg.addUrl, {
              [cfg.empField]: emp.id,
              dates: [{ date: iso, is_special: targetSpecial }]
            });
          }
        }
        await this.fetchSchedule();
      } catch (err) {
        console.error('toggleMatrixCell error:', err);
        Swal.fire('บันทึกไม่สำเร็จ', 'ไม่สามารถปรับข้อมูลเวรได้ กรุณาลองใหม่อีกครั้ง', 'error');
      } finally {
        this.savingCellKey = '';
      }
    },

    getStaffOnDuty(day, isCurrentMonth) {
      if (!isCurrentMonth) return [];
      const dutyList = [];
      const dayKey = `d${day}`;

      if (this.rawScheduleData) {
        this.rawScheduleData.forEach((person) => {
          const shift = person[dayKey];
          if (shift && shift.trim() !== '') {
            dutyList.push({ name: person.name, shift: shift });
          }
        });
      }
      return dutyList;
    },

    extractContacts(data) {
      return data
        .filter((p) => p.phone)
        .map((person) => ({ name: person.name, phone: person.phone }));
    },

    changeMonth(offset) {
      let newMonth = this.selectedMonth + offset;
      if (newMonth > 12) {
        newMonth = 1;
        this.currentYear++;
      } else if (newMonth < 1) {
        newMonth = 12;
        this.currentYear--;
      }
      this.selectedMonth = newMonth;
      this.fetchSchedule();
    },

    handleMonthSelectChange() {
      this.fetchSchedule();
    },

    goToAddPage() {
      if (this.currentTab === 'it') {
        this.$router.push({ path: '/from-duty' });
      } else if (this.currentTab === 'claim') {
        this.$router.push({ path: '/from-dutyclaim' });
      } else {
        this.$router.push({ path: '/from-dutyopdcard' });
      }
    },
    goToDeletePage() {
      if (this.currentTab === 'it') {
        this.$router.push({ path: '/manager_duties_it' });
      } else if (this.currentTab === 'claim') {
        this.$router.push({ path: '/manager_duties_claim' });
      } else {
        this.$router.push({ path: '/manager_duties_opdcard' });
      }
    },


    getShiftClass(shiftCode) {
      if (!shiftCode) return 'text-bg-light';
      const code = shiftCode.toLowerCase();
      if (code.includes('ช') || code.includes('m') || code.includes('8'))
        return 'text-bg-primary bg-gradient';
      if (code.includes('บ') || code.includes('e') || code.includes('16'))
        return 'text-bg-warning text-dark bg-gradient';
      if (code.includes('ด') || code.includes('n') || code.includes('0'))
        return 'text-bg-dark bg-gradient';
      return 'text-bg-light border text-dark';
    },

    // --- Add Forgotten Time Feature ---
    async openScanModal() {
      if (this.staffList.length === 0) {
        await this.fetchStaffList();
      }
      this.scanMonth = this.selectedMonth || new Date().getMonth() + 1;
      this.scanYear = this.currentYear || new Date().getFullYear();
      this.showScanModal = true;
      this.showScanStaffDropdown = false;
      this.searchQuery = '';
      this.scanMonthLogs = [];
      this.buildScanMonthRows();
    },
    closeScanModal() {
      this.showScanModal = false;
      this.showScanStaffDropdown = false;
      this.searchQuery = '';
      this.scanForm.target_user_id = '';
      this.scanMonthLogs = [];
      this.scanMonthRows = [];
    },
    async selectScanStaff(staff) {
      this.scanForm.target_user_id = staff.ID;
      this.searchQuery = staff.FULLNAME;
      this.showScanStaffDropdown = false;
      await this.loadScanMonthLogs();
    },
    buildScanMonthRows() {
      const daysInMonth = new Date(this.scanYear, this.scanMonth, 0).getDate();
      const dayNames = ['อา.', 'จ.', 'อ.', 'พ.', 'พฤ.', 'ศ.', 'ส.'];
      const logsByDate = new Map();
      for (const lg of this.scanMonthLogs || []) {
        const dStr = String(lg.date || '').slice(0, 10);
        if (!dStr) continue;
        if (!logsByDate.has(dStr)) logsByDate.set(dStr, []);
        logsByDate.get(dStr).push(lg);
      }
      const rows = [];
      for (let d = 1; d <= daysInMonth; d++) {
        const dateStr = `${this.scanYear}-${String(this.scanMonth).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
        const dow = new Date(this.scanYear, this.scanMonth - 1, d).getDay();
        const existing = logsByDate.get(dateStr) || [];
        rows.push({
          day: d,
          date: dateStr,
          dayName: dayNames[dow],
          isWeekend: dow === 0 || dow === 6,
          existing,
          hasIn: existing.some((x) => x.type === 'C/In'),
          hasOut: existing.some((x) => x.type === 'C/Out'),
          addInTime: '',
          addOutTime: ''
        });
      }
      this.scanMonthRows = rows;
    },
    clearAllPendingScans() {
      for (const r of this.scanMonthRows || []) {
        r.addInTime = '';
        r.addOutTime = '';
      }
    },
    async loadScanMonthLogs() {
      if (!this.scanForm.target_user_id) {
        this.scanMonthLogs = [];
        this.buildScanMonthRows();
        return;
      }
      this.isScanMonthLoading = true;
      try {
        const token = localStorage.getItem('user_token');
        const startDate = `${this.scanYear}-${String(this.scanMonth).padStart(2, '0')}-01`;
        const lastDay = new Date(this.scanYear, this.scanMonth, 0).getDate();
        const endDate = `${this.scanYear}-${String(this.scanMonth).padStart(2, '0')}-${String(lastDay).padStart(2, '0')}`;
        const response = await axios.get('/api-hosoffice/get_finger_scan.php', {
          params: {
            user_id: this.scanForm.target_user_id,
            start_date: startDate,
            end_date: endDate
          },
          headers: { Authorization: `Bearer ${token}` }
        });
        this.scanMonthLogs = response.data?.status === 'success' ? (response.data.data || []) : [];
      } catch (err) {
        console.error('Load scan month error:', err);
        this.scanMonthLogs = [];
      } finally {
        this.buildScanMonthRows();
        this.isScanMonthLoading = false;
      }
    },
    setDayShift(row, inTime, outTime) {
      row.addInTime = inTime;
      row.addOutTime = outTime;
    },
    removeScanEntry(index) {
      this.scanForm.entries.splice(index, 1);
    },
    async fetchStaffList() {
      try {
        const token = localStorage.getItem('user_token');
        const response = await axios.get('/api-hosoffice/get_authorized_staff.php', {
          headers: { Authorization: `Bearer ${token}` }
        });
        if (response.data.status === 'success') {
          this.staffList = response.data.data;
        } else {
          Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถดึงรายชื่อเจ้าหน้าที่ได้: ' + response.data.message, 'error');
        }
      } catch (error) {
        console.error('Fetch Staff Error:', error);
        Swal.fire('เกิดข้อผิดพลาด', 'เกิดข้อผิดพลาดในการดึงรายชื่อ', 'error');
      }
    },
    async submitScanForm() {
      if (!this.scanForm.target_user_id) {
        Swal.fire('แจ้งเตือน', 'กรุณาเลือกชื่อเจ้าหน้าที่', 'warning');
        return;
      }

      const entriesPayload = [];
      for (const row of this.scanMonthRows || []) {
        if (row.addInTime) {
          entriesPayload.push({ datetime: `${row.date} ${row.addInTime}:00`, type: 'C/In' });
        }
        if (row.addOutTime) {
          entriesPayload.push({ datetime: `${row.date} ${row.addOutTime}:00`, type: 'C/Out' });
        }
      }

      if (entriesPayload.length === 0) {
        Swal.fire('แจ้งเตือน', 'กรุณากรอกเวลาที่ต้องการเพิ่มอย่างน้อย 1 รายการ', 'warning');
        return;
      }

      try {
        const token = localStorage.getItem('user_token');
        const response = await axios.post(
          '/api-hosoffice/add_fingerscan_manual.php',
          {
            target_user_id: this.scanForm.target_user_id,
            entries: entriesPayload
          },
          {
            headers: { Authorization: `Bearer ${token}` }
          }
        );

        if (response.data.status === 'success') {
          Swal.fire({
            icon: 'success',
            title: 'เพิ่มข้อมูลเรียบร้อยแล้ว',
            text: response.data.message,
            timer: 1800,
            showConfirmButton: false
          });
          this.closeScanModal();
        } else {
          Swal.fire('เกิดข้อผิดพลาด', response.data.message || 'ไม่สามารถบันทึกได้', 'error');
        }
      } catch (error) {
        console.error('Submit Error:', error);
        Swal.fire('เกิดข้อผิดพลาด', 'เกิดข้อผิดพลาดในการบันทึก', 'error');
      }
    },
    processTime() {
      // Open Modal instead of direct confirm
      this.processForm.month = this.selectedMonth; // Default to current view
      this.processForm.year = this.currentYear;
      this.showProcessModal = true;
    },
    closeProcessModal() {
      this.showProcessModal = false;
    },
    async confirmProcessTime() {
      const monthLabel = `${this.months[this.processForm.month - 1]} ${this.processForm.year}`;
      const result = await Swal.fire({
        icon: 'warning',
        title: 'ยืนยันการประมวลผลเวลา',
        html: `ต้องการประมวลผลเวลาประจำเดือน <b>${monthLabel}</b> ใช่หรือไม่?<br><small class="text-muted">ข้อมูลเก่าในระบบสำหรับเดือนนี้จะถูกล้างและคำนวณใหม่</small>`,
        showCancelButton: true,
        confirmButtonText: 'ยืนยันประมวลผล',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: '#eab308',
        cancelButtonColor: '#64748b',
        reverseButtons: true
      });
      if (!result.isConfirmed) {
        return;
      }

      Swal.fire({
        title: 'กำลังประมวลผลเวลา...',
        text: `กรุณารอสักครู่ (${monthLabel})`,
        allowOutsideClick: false,
        didOpen: () => {
          Swal.showLoading();
        }
      });

      try {
        const token = localStorage.getItem('user_token');
        const response = await axios.post(
          '/api-hosoffice/process_finger_scan.php',
          {
            year: this.processForm.year,
            month: this.processForm.month
          },
          {
            headers: { Authorization: `Bearer ${token}` }
          }
        );

        if (response.data.status === 'success') {
          await Swal.fire({
            icon: 'success',
            title: 'ประมวลผลเสร็จสิ้น',
            text: `ประมวลผลเวลาประจำเดือน ${monthLabel} เรียบร้อยแล้ว`,
            timer: 1800,
            showConfirmButton: false
          });
          this.closeProcessModal();
          // if processed month == view month, refresh
          if (
            this.processForm.month === this.selectedMonth &&
            this.processForm.year === this.currentYear
          ) {
            this.fetchSchedule();
          }
        } else {
          Swal.fire('เกิดข้อผิดพลาด', response.data.message || 'ไม่สามารถประมวลผลได้', 'error');
        }
      } catch (error) {
        console.error('Process Error', error);
        Swal.fire('เกิดข้อผิดพลาด', 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์', 'error');
      }
    },

    // --- Check Time Feature ---
    async openCheckTimeModal() {
      if (this.staffList.length === 0) {
        await this.fetchStaffList();
      }
      this.checkTimeUserId = '';
      this.checkTimeLogs = [];
      this.showCheckTimeModal = true;
    },
    closeCheckTimeModal() {
      this.showCheckTimeModal = false;
      this.checkTimeLogs = [];
    },
    async selectCheckTimeStaff(staff) {
      this.checkTimeUserId = staff.ID;
      this.checkTimeSearch = staff.FULLNAME;
      this.showCheckTimeDropdown = false;
      await this.fetchCheckTimeLogs();
    },
    formatScanDateThai(dateStr) {
      if (!dateStr) return '-';
      const d = new Date(String(dateStr).slice(0, 10) + 'T00:00:00');
      if (Number.isNaN(d.getTime())) return dateStr;
      const dayNames = ['อา.', 'จ.', 'อ.', 'พ.', 'พฤ.', 'ศ.', 'ส.'];
      return `${d.getDate()} ${this.months[d.getMonth()]} ${d.getFullYear() + 543} (${dayNames[d.getDay()]})`;
    },
    async fetchCheckTimeLogs() {
      if (!this.checkTimeUserId) return;

      this.isCheckTimeLoading = true;
      this.checkTimeLogs = [];

      try {
        const token = localStorage.getItem('user_token');
        // Calculate start and end date of selected month
        const startDate = `${this.checkTimeYear}-${String(this.checkTimeMonth).padStart(2, '0')}-01`;
        const lastDay = new Date(this.checkTimeYear, this.checkTimeMonth, 0).getDate();
        const endDate = `${this.checkTimeYear}-${String(this.checkTimeMonth).padStart(2, '0')}-${lastDay}`;

        const response = await axios.get('/api-hosoffice/get_finger_scan.php', {
          params: {
            user_id: this.checkTimeUserId,
            start_date: startDate,
            end_date: endDate
          },
          headers: { Authorization: `Bearer ${token}` }
        });

        if (response.data.status === 'success') {
          this.checkTimeLogs = response.data.data;
        } else {
          Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถดึงข้อมูลได้: ' + response.data.message, 'error');
        }
      } catch (error) {
        console.error('Check Time Error', error);
        Swal.fire('เกิดข้อผิดพลาด', 'เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
      } finally {
        this.isCheckTimeLoading = false;
      }
    },
    async updateFingerScan(log) {
      const result = await Swal.fire({
        icon: 'question',
        title: 'ยืนยันการแก้ไขข้อมูล',
        text: `ต้องการแก้ไขข้อมูล ${log.date} เวลา ${log.time} (${log.type}) ใช่หรือไม่?`,
        showCancelButton: true,
        confirmButtonText: 'บันทึก',
        cancelButtonText: 'ยกเลิก',
        reverseButtons: true
      });
      if (!result.isConfirmed) return;

      try {
        const token = localStorage.getItem('user_token');
        const response = await axios.post(
          '/api-hosoffice/update_finger_scan.php',
          {
            id: log.id,
            time: log.time,
            type: log.type,
            date: log.date
          },
          {
            headers: { Authorization: `Bearer ${token}` }
          }
        );

        if (response.data.status === 'success') {
          Swal.fire({ icon: 'success', title: 'บันทึกข้อมูลสำเร็จ', timer: 1500, showConfirmButton: false });
        } else {
          Swal.fire('เกิดข้อผิดพลาด', response.data.message || 'ไม่สามารถบันทึกได้', 'error');
        }
      } catch (error) {
        console.error('Update Error', error);
        Swal.fire('เกิดข้อผิดพลาด', 'เกิดข้อผิดพลาดในการบันทึก', 'error');
      }
    },
    async deleteFingerScan(log) {
      const result = await Swal.fire({
        icon: 'warning',
        title: 'ยืนยันการลบรายการ',
        text: `ต้องการลบรายการ ${log.date} เวลา ${log.time} หรือไม่?`,
        showCancelButton: true,
        confirmButtonText: 'ลบรายการ',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: '#dc2626',
        reverseButtons: true
      });
      if (!result.isConfirmed) return;

      try {
        const token = localStorage.getItem('user_token');
        const response = await axios.post(
          '/api-hosoffice/delete_finger_scan.php',
          {
            id: log.id
          },
          {
            headers: { Authorization: `Bearer ${token}` }
          }
        );

        if (response.data.status === 'success') {
          this.checkTimeLogs = this.checkTimeLogs.filter((l) => l.id !== log.id);
          Swal.fire({ icon: 'success', title: 'ลบข้อมูลสำเร็จ', timer: 1500, showConfirmButton: false });
        } else {
          Swal.fire('เกิดข้อผิดพลาด', response.data.message || 'ไม่สามารถลบได้', 'error');
        }
      } catch (error) {
        console.error('Delete Error', error);
        Swal.fire('เกิดข้อผิดพลาด', 'เกิดข้อผิดพลาดในการลบ', 'error');
      }
    },

    // --- Working Days Management ---
    openWorkingDaysModal() {
      this.showWorkingDaysModal = true;
      this.fetchWorkingDays();
    },
    closeWorkingDaysModal() {
      this.showWorkingDaysModal = false;
    },
    formatDate(dateStr) {
      if (!dateStr) return '';
      const d = new Date(dateStr);
      return d.toLocaleDateString('th-TH', { day: 'numeric', month: 'short', year: '2-digit' }); // 1 ก.ย. 66
    },
    async fetchWorkingDays() {
      this.isLoadingWorkingDays = true;
      this.workingDaysList = [];
      try {
        const token = localStorage.getItem('user_token');
        const res = await axios.get('/api-digital/schedule/get_government_dates.php', {
          params: {
            month: this.workingDaysForm.month,
            year: this.workingDaysForm.year
          },
          headers: { Authorization: `Bearer ${token}` }
        });
        if (res.data.status === 'success') {
          this.workingDaysList = res.data.data;
        }
      } catch (e) {
        console.error(e);
      } finally {
        this.isLoadingWorkingDays = false;
      }
    },
    async generateWorkingDays() {
      const result = await Swal.fire({
        icon: 'question',
        title: 'ยืนยันการสร้างข้อมูลวันทำการ',
        text: `ต้องการสร้างข้อมูลวันทำการสำหรับเดือน ${this.months[this.workingDaysForm.month - 1]} ${this.workingDaysForm.year} ใช่หรือไม่?`,
        showCancelButton: true,
        confirmButtonText: 'ยืนยัน',
        cancelButtonText: 'ยกเลิก',
        reverseButtons: true
      });
      if (!result.isConfirmed) return;

      this.isLoadingWorkingDays = true;
      try {
        const token = localStorage.getItem('user_token');
        const res = await axios.post(
          '/api-digital/schedule/generate_government_dates.php',
          {
            month: this.workingDaysForm.month,
            year: this.workingDaysForm.year
          },
          {
            headers: { Authorization: `Bearer ${token}` }
          }
        );

        if (res.data.status === 'success') {
          Swal.fire({ icon: 'success', title: 'สำเร็จ', text: res.data.message, timer: 1800, showConfirmButton: false });
          this.fetchWorkingDays();
        } else {
          Swal.fire('ไม่สำเร็จ', res.data.message || 'ไม่สามารถสร้างข้อมูลได้', 'error');
        }
      } catch (e) {
        console.error(e);
        Swal.fire('เกิดข้อผิดพลาด', 'Error generating dates', 'error');
      } finally {
        this.isLoadingWorkingDays = false;
      }
    },
    async deleteWorkingDay(dateObj) {
      const result = await Swal.fire({
        icon: 'warning',
        title: 'ยืนยันการลบวันทำการ',
        text: `ต้องการลบวันที่ ${this.formatDate(dateObj.gov_date)} ออกจากวันทำการใช่หรือไม่?`,
        showCancelButton: true,
        confirmButtonText: 'ลบ',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: '#dc2626',
        reverseButtons: true
      });
      if (!result.isConfirmed) return;

      try {
        const token = localStorage.getItem('user_token');
        const res = await axios.post(
          '/api-digital/schedule/delete_government_date.php',
          {
            id: dateObj.gov_id
          },
          {
            headers: { Authorization: `Bearer ${token}` }
          }
        );

        if (res.data.status === 'success') {
          this.workingDaysList = this.workingDaysList.filter((d) => d.gov_id !== dateObj.gov_id);
        } else {
          Swal.fire('ไม่สำเร็จ', res.data.message || 'ไม่สามารถลบได้', 'error');
        }
      } catch (e) {
        console.error(e);
        Swal.fire('เกิดข้อผิดพลาด', 'Error deleting date', 'error');
      }
    },

    // --- Daily Schedule MOPH Notify ---
    syncNotifyDeptState(deptIdsStr) {
      const val = String(deptIdsStr || '14,27').trim().toUpperCase();
      if (val === 'ALL') {
        this.notifyDeptPreset = 'all';
        this.notifySelectedDeptIds = [];
        this.notifyForm.dept_ids = 'ALL';
      } else {
        const list = val.split(',').map((s) => s.trim()).filter(Boolean);
        this.notifySelectedDeptIds = list;
        this.notifyForm.dept_ids = list.join(',') || '14,27';
        this.notifyDeptPreset = (list.length === 2 && list.includes('14') && list.includes('27')) ? 'default' : 'custom';
      }
    },
    setNotifyDeptPreset(preset) {
      this.notifyDeptPreset = preset;
      if (preset === 'default') {
        this.notifySelectedDeptIds = ['14', '27'];
        this.notifyForm.dept_ids = '14,27';
        this.fetchNotifyPreview();
      } else if (preset === 'all') {
        this.notifySelectedDeptIds = [];
        this.notifyForm.dept_ids = 'ALL';
        this.fetchNotifyPreview();
      } else {
        if (this.notifySelectedDeptIds.length === 0) {
          this.notifySelectedDeptIds = ['14', '27'];
        }
        this.notifyForm.dept_ids = this.notifySelectedDeptIds.join(',');
      }
    },
    onCustomDeptChange() {
      this.notifyForm.dept_ids = this.notifySelectedDeptIds.join(',') || '14,27';
      this.fetchNotifyPreview();
    },
    async openNotifyModal() {
      this.showNotifyModal = true;
      this.notifyLoading = true;
      try {
        const token = localStorage.getItem('user_token');
        const res = await axios.get('/api-digital/schedule/daily_notify.php', {
          params: { date: this.notifyTargetDate },
          headers: { Authorization: `Bearer ${token}` }
        });
        if (res.data && res.data.status === 'success') {
          const s = res.data.settings || {};
          this.notifyChannels = res.data.channels || [];
          this.notifyForm.channel_mode = s.channel_mode || 'it';
          this.notifyForm.include_unapproved = Boolean(s.include_unapproved);
          this.notifyForm.notify_time = s.notify_time || '07:30';
          this.notifyForm.is_enabled = Boolean(s.is_enabled);
          this.notifyLastInfo = {
            last_sent_date: s.last_sent_date,
            last_sent_at: s.last_sent_at,
            last_status: s.last_status
          };
          this.notifySchedulerStatus = res.data.scheduler || null;
          this.notifyDepartments = res.data.departments || [];
          this.syncNotifyDeptState(s.dept_ids || '14,27');
          this.notifyPreview = res.data.preview || null;
        }
      } catch (err) {
        console.error('Error loading notify settings:', err);
        Swal.fire('ผิดพลาด', err.response?.data?.message || 'ไม่สามารถโหลดข้อมูลแจ้งเตือนได้', 'error');
      } finally {
        this.notifyLoading = false;
      }
    },
    closeNotifyModal() {
      this.showNotifyModal = false;
    },
    async fetchNotifyPreview() {
      this.notifyLoading = true;
      try {
        const token = localStorage.getItem('user_token');
        const res = await axios.get('/api-digital/schedule/daily_notify.php', {
          params: {
            date: this.notifyTargetDate,
            dept_ids: this.notifyForm.dept_ids,
            include_unapproved: this.notifyForm.include_unapproved ? 1 : 0
          },
          headers: { Authorization: `Bearer ${token}` }
        });
        if (res.data && res.data.status === 'success') {
          this.notifyPreview = res.data.preview || null;
        }
      } catch (err) {
        console.error('Error refreshing notify preview:', err);
      } finally {
        this.notifyLoading = false;
      }
    },
    async saveNotifySettings() {
      this.notifySaving = true;
      try {
        const token = localStorage.getItem('user_token');
        const res = await axios.post(
          '/api-digital/schedule/daily_notify.php',
          {
            action: 'save_settings',
            target_date: this.notifyTargetDate,
            ...this.notifyForm
          },
          { headers: { Authorization: `Bearer ${token}` } }
        );
        if (res.data && res.data.status === 'success') {
          const s = res.data.settings || {};
          if (res.data.channels) {
            this.notifyChannels = res.data.channels;
          }
          this.notifySchedulerStatus = res.data.scheduler || this.notifySchedulerStatus;
          this.notifyLastInfo = {
            last_sent_date: s.last_sent_date,
            last_sent_at: s.last_sent_at,
            last_status: s.last_status
          };
          this.notifyPreview = res.data.preview || this.notifyPreview;
          Swal.fire({ icon: 'success', title: 'บันทึกสำเร็จ', text: res.data.message, timer: 1600, showConfirmButton: false });
        } else {
          Swal.fire('ผิดพลาด', res.data?.message || 'บันทึกไม่สำเร็จ', 'error');
        }
      } catch (err) {
        Swal.fire('ผิดพลาด', err.response?.data?.message || 'ไม่สามารถบันทึกการตั้งค่าได้', 'error');
      } finally {
        this.notifySaving = false;
      }
    },
    async sendNotifyNow() {
      const confirmResult = await Swal.fire({
        title: 'ยืนยันส่งแจ้งเตือนเข้า LINE?',
        text: `ส่งสรุปเวรห้องบัตร, ผู้ลา และไปราชการของวันที่ ${this.notifyTargetDate} ผ่าน MOPH Notify`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'ส่งเลย',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: '#198754'
      });
      if (!confirmResult.isConfirmed) return;

      this.notifySending = true;
      try {
        const token = localStorage.getItem('user_token');
        const res = await axios.post(
          '/api-digital/schedule/daily_notify.php',
          {
            action: 'send_now',
            save_before_send: true,
            target_date: this.notifyTargetDate,
            ...this.notifyForm
          },
          { headers: { Authorization: `Bearer ${token}` } }
        );
        if (res.data && res.data.status === 'success') {
          const s = res.data.settings || {};
          this.notifyLastInfo = {
            last_sent_date: s.last_sent_date,
            last_sent_at: s.last_sent_at,
            last_status: s.last_status
          };
          if (res.data.summary) this.notifyPreview = res.data.summary;
          Swal.fire('ส่งสำเร็จ!', res.data.message, 'success');
        } else {
          Swal.fire('ส่งไม่สำเร็จ', res.data?.message || 'เกิดข้อผิดพลาดในการส่ง MOPH Notify', 'error');
        }
      } catch (err) {
        Swal.fire('ผิดพลาด', err.response?.data?.message || 'เชื่อมต่อเซิร์ฟเวอร์ไม่สำเร็จ', 'error');
      } finally {
        this.notifySending = false;
      }
    }
  },

  async mounted() {
    try {
      const response = await axios.get('/api-hosoffice/get_user_profile.php');
      if (response.data.status === 'success') {
        const accessStr = String(response.data.access_user || response.data.user?.access_user || '');
        const accessList = accessStr.split(':').map((x) => x.trim()).filter(Boolean);
        const role = String(localStorage.getItem('user_role') || '').toLowerCase();
        const isAllowedRole =
          accessList.includes('administrator') ||
          accessList.includes('menu_it_schedule') ||
          role === 'admin' ||
          role === 'administrator';

        if (!isAllowedRole) {
          await Swal.fire('ไม่มีสิทธิ์เข้าถึง', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้ (เฉพาะผู้ดูแลระบบ หรือผู้ได้รับสิทธิ์จัดตารางเวร IT)', 'warning');
          this.$router.push('/home-backoffice');
          return;
        }

        this.hasAccess = true;
      } else {
        await Swal.fire('ไม่สามารถตรวจสอบสิทธิ์ได้', 'กรุณาเข้าสู่ระบบใหม่อีกครั้ง', 'error');
        this.$router.push('/home-backoffice');
        return;
      }
    } catch (error) {
      console.error(error);
      await Swal.fire('เกิดข้อผิดพลาด', 'เกิดข้อผิดพลาดในการตรวจสอบสิทธิ์', 'error');
      this.$router.push('/home-backoffice');
      return;
    }

    this.fetchSchedule();
  }
};
</script>

<style scoped>
/* --- Premium Layout & Typography --- */
@import url('https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap');

.container-fluid {
  font-family: 'Sarabun', sans-serif;
  background-color: #f8f9fa;
}

/* --- Sidebar --- */
aside {
  background: white;
  transition: all 0.3s ease;
}

.nav-pills .nav-link {
  border-radius: 50px; /* Pill shape for premium feel */
  padding: 10px 20px;
  font-weight: 500;
  transition: all 0.2s ease-in-out;
  color: #6c757d;
  margin-bottom: 4px;
}

.nav-pills .nav-link:hover:not(.active) {
  background-color: #f3e5f5; /* Light purple tint */
  color: #6f42c1;
  transform: translateX(5px);
}

.nav-pills .nav-link.active {
  background: linear-gradient(135deg, #6f42c1 0%, #8e24aa 100%);
  box-shadow: 0 4px 10px rgba(111, 66, 193, 0.3);
  color: white !important;
}

/* --- Contacts List --- */
.contacts-section h6 {
  letter-spacing: 0.5px;
  font-size: 0.75rem;
  font-weight: 700;
  color: #adb5bd !important;
}
.list-group-item {
  border: none;
  border-radius: 8px !important;
  margin-bottom: 4px;
  transition: background-color 0.2s;
}
.list-group-item:hover {
  background-color: #f8f9fa;
}

/* --- Header --- */
header {
  background-color: rgba(255, 255, 255, 0.95) !important;
  backdrop-filter: blur(10px);
}

/* --- Buttons --- */
.btn {
  border-radius: 50px; /* Fully rounded buttons */
  font-weight: 500;
  transition: all 0.2s;
}
.btn:active {
  transform: scale(0.98);
}
.btn-purple {
  background: linear-gradient(135deg, #6f42c1 0%, #5e35b1 100%);
  border: none;
  box-shadow: 0 4px 6px rgba(111, 66, 193, 0.25);
}
.btn-purple:hover {
  background: linear-gradient(135deg, #5e35b1 0%, #4527a0 100%);
  box-shadow: 0 6px 12px rgba(111, 66, 193, 0.35);
  transform: translateY(-1px);
}
.btn-warning {
  background: linear-gradient(135deg, #ffc107 0%, #ffb300 100%);
  border: none;
  color: #000;
  box-shadow: 0 4px 6px rgba(255, 193, 7, 0.3);
}
.btn-warning:hover {
  background: linear-gradient(135deg, #ffb300 0%, #ffa000 100%);
  transform: translateY(-1px);
}

/* --- Calendar Grid --- */
.calendar-grid-header,
.calendar-grid-body {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
}

.calendar-grid-header div {
  text-transform: uppercase;
  letter-spacing: 1px;
  font-size: 0.85rem;
  color: #6c757d;
}

.calendar-cell {
  min-height: 120px;
  background-color: white;
  transition: all 0.2s ease;
  border-color: #f1f3f5 !important;
}

.calendar-cell:hover {
  background-color: #fafafa;
  z-index: 5;
}

.today-circle {
  width: 28px;
  height: 28px;
  background: linear-gradient(135deg, #6f42c1 0%, #8e24aa 100%);
  color: white;
  border-radius: 50%;
  font-weight: bold;
  box-shadow: 0 3px 6px rgba(111, 66, 193, 0.4);
}

/* --- Shifts --- */
.shift-container {
  max-height: 90px;
  overflow-y: auto;
}
.badge {
  padding: 6px 10px;
  border-radius: 6px;
  font-weight: 500;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
  border: none !important;
  margin-bottom: 2px !important;
}

/* Custom Scrollbar */
.custom-scrollbar::-webkit-scrollbar {
  width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background-color: #d1c4e9;
  border-radius: 4px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background-color: #b39ddb;
}

@media (max-width: 768px) {
  .calendar-cell {
    min-height: 80px;
    padding: 0.25rem !important;
  }
}

/* Matrix Schedule Styles */
.matrix-table th,
.matrix-table td {
  border-color: #e2e8f0;
  vertical-align: middle;
}

.matrix-name-col {
  position: sticky;
  left: 0;
  z-index: 4;
  min-width: 190px;
  padding: 0.45rem 0.75rem !important;
  box-shadow: 2px 0 6px rgba(15, 23, 42, 0.05);
}

.matrix-day-col {
  min-width: 34px;
  user-select: none;
}

.matrix-cell {
  height: 44px;
  min-width: 34px;
  cursor: pointer;
  user-select: none;
  transition: background-color 0.12s ease;
}

.matrix-cell:hover {
  background-color: #f3e8ff !important;
}

.matrix-weekend {
  background-color: #eef2f7 !important;
}

.matrix-holiday {
  background-color: #ffe4e6 !important;
}

.matrix-today {
  background-color: #faf5ff !important;
  box-shadow: inset 0 2px 0 #7c3aed;
}

.matrix-pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 24px;
  height: 24px;
  padding: 0 5px;
  border-radius: 6px;
  font-size: 0.75rem;
  font-weight: 700;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.12);
}

.bg-purple-subtle {
  background-color: #f3e8ff !important;
}

.border-purple-subtle {
  border-color: #d8b4fe !important;
}
</style>
```
