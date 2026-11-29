<template>
  <div class="container-fluid py-4 px-3 px-md-4 bg-light min-vh-100">
    <!-- Top Header -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
      <div class="card-body p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div class="d-flex align-items-center gap-3">
            <div
              class="d-flex align-items-center justify-content-center rounded-3 text-purple"
              style="width: 48px; height: 48px; background: rgba(111, 66, 193, 0.12)"
            >
              <i class="bi bi-award-fill fs-3"></i>
            </div>
            <div>
              <h2 class="h4 mb-0 fw-bold text-purple">
                ระบบเก็บใบประกาศและติดตามการอบรมเจ้าหน้าที่
              </h2>
              <div class="text-muted small">
                บันทึกใบประกาศนียบัตร ตรวจสอบความครบถ้วนตามหลักสูตรบังคับ และติดตามวันหมดอายุ
              </div>
            </div>
          </div>

          <div class="d-flex flex-wrap align-items-center gap-2">
            <button
              type="button"
              class="btn btn-outline-primary rounded-pill px-3 fw-semibold"
              @click="openCourseModal()"
            >
              <i class="bi bi-plus-circle me-1"></i> เพิ่มหัวข้อใบประกาศ
            </button>
            <button
              type="button"
              class="btn btn-primary rounded-pill px-3 fw-semibold shadow-sm"
              @click="openUploadModal()"
            >
              <i class="bi bi-cloud-upload me-1"></i> อัปโหลดใบประกาศ
            </button>
            <button
              type="button"
              class="btn btn-outline-secondary rounded-pill px-3 fw-semibold"
              @click="$router.push('/home-backoffice')"
            >
              <i class="bi bi-house-fill me-1"></i> กลับหน้าเมนู
            </button>
          </div>
        </div>

        <!-- Tabs -->
        <ul class="nav nav-pills gap-2 mt-3 pt-3 border-top">
          <li class="nav-item">
            <button
              type="button"
              class="nav-link rounded-pill fw-semibold"
              :class="activeTab === 'my' ? 'active bg-purple text-white' : 'text-secondary bg-light'"
              @click="activeTab = 'my'"
            >
              <i class="bi bi-person-badge me-1"></i> ใบประกาศของฉัน
            </button>
          </li>
          <li class="nav-item">
            <button
              type="button"
              class="nav-link rounded-pill fw-semibold"
              :class="activeTab === 'matrix' ? 'active bg-purple text-white' : 'text-secondary bg-light'"
              @click="activeTab = 'matrix'"
            >
              <i class="bi bi-grid-3x3-gap-fill me-1"></i> ติดตามความครบถ้วน (Matrix)
            </button>
          </li>
          <li class="nav-item">
            <button
              type="button"
              class="nav-link rounded-pill fw-semibold"
              :class="activeTab === 'courses' ? 'active bg-purple text-white' : 'text-secondary bg-light'"
              @click="activeTab = 'courses'"
            >
              <i class="bi bi-sliders me-1"></i> หัวข้อใบประกาศ / หลักสูตร
            </button>
          </li>
        </ul>
      </div>
    </div>

    <div v-if="loading" class="text-center py-5 text-muted">
      <div class="spinner-border text-primary me-2"></div> กำลังโหลดข้อมูล...
    </div>

    <!-- TAB 1: ใบประกาศของฉัน -->
    <div v-else-if="activeTab === 'my'">
      <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
              <h5 class="fw-bold mb-0 text-dark">
                รายการหลักสูตรของ {{ currentUser?.FULLNAME || 'ผู้ใช้งาน' }}
              </h5>
              <div class="small text-muted">
                {{ currentUser?.HR_DEPARTMENT_SUB_NAME || '-' }}
              </div>
            </div>
            <div class="d-flex align-items-center gap-2">
              <span class="badge bg-success-subtle text-success border px-3 py-2 rounded-pill">
                ครบแล้ว {{ mySummary.passed }} / {{ mySummary.total }} หลักสูตร
              </span>
            </div>
          </div>

          <div v-if="myCourseRows.length === 0" class="text-center py-5 bg-light rounded-3 text-muted">
            ยังไม่มีหลักสูตรบังคับที่กำหนดไว้ (ผู้ดูแลระบบสามารถเพิ่มหลักสูตรได้ที่แท็บ "ตั้งค่าหลักสูตรบังคับ")
          </div>

          <div v-else class="row g-3">
            <div v-for="row in myCourseRows" :key="'my-c-' + row.course.id" class="col-md-6 col-lg-4">
              <div class="card h-100 border rounded-4 shadow-xs">
                <div class="card-body d-flex flex-column p-3">
                  <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <h6 class="fw-bold text-dark mb-0">{{ row.course.course_name }}</h6>
                    <span class="badge rounded-pill flex-shrink-0" :class="row.statusInfo.badgeCls">
                      {{ row.statusInfo.label }}
                    </span>
                  </div>
                  <div class="small text-muted mb-2">
                    {{ row.course.description || 'หลักสูตรอบรมตามเกณฑ์ที่กำหนด' }}
                  </div>
                  <div class="small text-secondary mb-3">
                    <div>
                      <i class="bi bi-clock me-1"></i>
                      อายุใบประกาศ:
                      <strong>{{ Number(row.course.validity_months) > 0 ? row.course.validity_months + ' เดือน' : 'ตลอดชีพ' }}</strong>
                    </div>
                    <div v-if="row.cert">
                      <i class="bi bi-calendar-check me-1 text-success"></i>
                      อบรมวันที่: <strong>{{ formatThaiDate(row.cert.trained_date) }}</strong>
                    </div>
                    <div v-if="row.cert?.expire_date">
                      <i class="bi bi-calendar-x me-1 text-danger"></i>
                      หมดอายุ: <strong>{{ formatThaiDate(row.cert.expire_date) }}</strong>
                    </div>
                  </div>

                  <div class="mt-auto d-flex flex-wrap gap-2 pt-2 border-top">
                    <button
                      v-if="row.cert?.file_url"
                      type="button"
                      class="btn btn-sm btn-outline-primary rounded-pill px-3"
                      @click="openPreviewModal(row.cert, row.course.course_name)"
                    >
                      <i class="bi bi-eye me-1"></i> ดูใบประกาศ
                    </button>
                    <button
                      type="button"
                      class="btn btn-sm btn-success rounded-pill px-3"
                      @click="openUploadModal(currentUser, row.course.id)"
                    >
                      <i class="bi bi-upload me-1"></i> {{ row.cert ? 'อัปโหลดใหม่' : 'ส่งใบประกาศ' }}
                    </button>
                    <button
                      v-if="row.cert"
                      type="button"
                      class="btn btn-sm btn-outline-danger rounded-pill px-2 ms-auto"
                      @click="deleteCertificate(row.cert)"
                      title="ลบใบประกาศนี้"
                    >
                      <i class="bi bi-trash"></i>
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 2: ติดตามความครบถ้วน (Compliance Matrix) -->
    <div v-else-if="activeTab === 'matrix'">
      <!-- KPI Cards -->
      <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3">
              <div class="small text-muted fw-semibold">บุคลากรในรายการ</div>
              <div class="fs-3 fw-bold text-dark">{{ matrixRows.length }} <span class="fs-6 fw-normal text-muted">คน</span></div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3">
              <div class="small text-muted fw-semibold">อบรมครบทุกหลักสูตร</div>
              <div class="fs-3 fw-bold text-success">
                {{ matrixKpi.completeCount }}
                <span class="fs-6 fw-normal text-muted">({{ matrixKpi.completePct }}%)</span>
              </div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3">
              <div class="small text-muted fw-semibold">มีหลักสูตรใกล้หมดอายุ</div>
              <div class="fs-3 fw-bold text-warning">{{ matrixKpi.expiringCount }} <span class="fs-6 fw-normal text-muted">คน</span></div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3">
              <div class="small text-muted fw-semibold">ยังไม่ครบ / หมดอายุ</div>
              <div class="fs-3 fw-bold text-danger">{{ matrixKpi.incompleteCount }} <span class="fs-6 fw-normal text-muted">คน</span></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Filter & Export Bar -->
      <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body p-3">
          <div class="row g-2 align-items-end">
            <div class="col-md-4">
              <label class="form-label small fw-bold text-secondary mb-1">กลุ่มงาน / หน่วยงาน</label>
              <select class="form-select" v-model="filterDeptId">
                <option value="">ทั้งหมด (ทุกกลุ่มงาน)</option>
                <option v-for="d in departments" :key="d.HR_DEPARTMENT_SUB_ID" :value="String(d.HR_DEPARTMENT_SUB_ID)">
                  {{ d.HR_DEPARTMENT_SUB_NAME }}
                </option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-bold text-secondary mb-1">สถานะความครบถ้วน</label>
              <select class="form-select" v-model="filterStatus">
                <option value="all">ทั้งหมด</option>
                <option value="complete">ครบทุกหลักสูตรแล้ว</option>
                <option value="incomplete">ยังไม่ครบ / หมดอายุ</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-bold text-secondary mb-1">ค้นหาชื่อเจ้าหน้าที่</label>
              <input type="text" class="form-control" v-model="searchQuery" placeholder="พิมพ์ชื่อ-สกุล..." />
            </div>
            <div class="col-md-2 d-grid">
              <button type="button" class="btn btn-success fw-semibold" @click="exportMatrixExcel" :disabled="matrixRows.length === 0">
                <i class="bi bi-file-earmark-excel me-1"></i> ส่งออก Excel
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Matrix Table -->
      <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive" style="max-height: 65vh">
          <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-light sticky-top" style="z-index: 4">
              <tr>
                <th class="sticky-name-col bg-light">ชื่อ - สกุล / กลุ่มงาน</th>
                <th
                  v-for="c in courses"
                  :key="'ch-' + c.id"
                  class="text-center small"
                  style="min-width: 130px"
                >
                  <div>{{ c.course_name }}</div>
                  <div class="text-muted fw-normal" style="font-size: 0.72rem">
                    {{ Number(c.validity_months) > 0 ? `ทุก ${c.validity_months} เดือน` : 'ตลอดชีพ' }}
                  </div>
                </th>
                <th class="text-center bg-light" style="min-width: 90px">ความครบ</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="courses.length === 0">
                <td colspan="2" class="text-center py-5 text-muted">
                  ยังไม่มีหลักสูตรที่กำหนด กรุณาเพิ่มหลักสูตรที่แท็บ "ตั้งค่าหลักสูตรบังคับ"
                </td>
              </tr>
              <tr v-else-if="matrixRows.length === 0">
                <td :colspan="courses.length + 2" class="text-center py-5 text-muted">
                  ไม่พบรายชื่อเจ้าหน้าที่ตามเงื่อนไขที่เลือก
                </td>
              </tr>
              <tr v-for="r in matrixRows" :key="'mr-' + r.person.ID">
                <td class="sticky-name-col bg-white">
                  <div class="fw-semibold small text-dark text-truncate" style="max-width: 220px">
                    {{ r.person.FULLNAME }}
                  </div>
                  <div class="text-muted text-truncate" style="font-size: 0.72rem; max-width: 220px">
                    {{ r.person.HR_DEPARTMENT_SUB_NAME || '-' }}
                  </div>
                </td>
                <td
                  v-for="cell in r.cells"
                  :key="'mc-' + r.person.ID + '-' + cell.course.id"
                  class="text-center p-1"
                >
                  <span v-if="!cell.required" class="text-muted small">-</span>
                  <div v-else class="d-inline-flex align-items-center gap-1">
                    <button
                      v-if="cell.cert"
                      type="button"
                      class="btn btn-sm py-0 px-2 rounded-pill fw-semibold"
                      :class="cell.statusInfo.btnCls"
                      @click="cell.cert.file_url ? openPreviewModal(cell.cert, cell.course.course_name) : openUploadModal(r.person, cell.course.id)"
                      :title="cell.cert.expire_date ? 'หมดอายุ: ' + formatThaiDate(cell.cert.expire_date) : 'อบรม: ' + formatThaiDate(cell.cert.trained_date)"
                    >
                      {{ cell.statusInfo.shortLabel }}
                    </button>
                    <button
                      v-else
                      type="button"
                      class="btn btn-sm py-0 px-2 rounded-pill btn-outline-danger"
                      @click="openUploadModal(r.person, cell.course.id)"
                      title="คลิกเพื่อเพิ่มใบประกาศ"
                    >
                      ✕ ขาด
                    </button>
                  </div>
                </td>
                <td class="text-center fw-bold bg-light">
                  <span :class="r.passedCount >= r.requiredCount ? 'text-success' : 'text-danger'">
                    {{ r.passedCount }}/{{ r.requiredCount }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- TAB 3: หัวข้อใบประกาศ / หลักสูตร -->
    <div v-else-if="activeTab === 'courses'">
      <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0 text-dark">หัวข้อใบประกาศ / หลักสูตรที่กำหนด</h5>
            <button type="button" class="btn btn-primary rounded-pill px-3 fw-semibold" @click="openCourseModal()">
              <i class="bi bi-plus-lg me-1"></i> เพิ่มหัวข้อใบประกาศ
            </button>
          </div>

          <div v-if="courses.length === 0" class="text-center py-5 bg-light rounded-3 text-muted">
            ยังไม่มีหลักสูตร กดปุ่ม "+ เพิ่มหลักสูตรใหม่" เพื่อเริ่มต้นกำหนดเกณฑ์การอบรม
          </div>

          <div v-else class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 50px" class="text-center">#</th>
                  <th>ชื่อหลักสูตร</th>
                  <th class="text-center">ชั่วโมง</th>
                  <th class="text-center">รอบทบทวน / อายุใบประกาศ</th>
                  <th>กลุ่มเป้าหมาย</th>
                  <th style="width: 130px" class="text-center">จัดการ</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(c, idx) in courses" :key="'cr-' + c.id">
                  <td class="text-center">{{ idx + 1 }}</td>
                  <td>
                    <div class="fw-bold text-dark">{{ c.course_name }}</div>
                    <div v-if="c.description" class="small text-muted">{{ c.description }}</div>
                  </td>
                  <td class="text-center">{{ Number(c.hours) > 0 ? c.hours + ' ชม.' : '-' }}</td>
                  <td class="text-center">
                    <span class="badge bg-info-subtle text-info-emphasis border px-2 py-1">
                      {{ Number(c.validity_months) > 0 ? `ทุก ${c.validity_months} เดือน` : 'ไม่มีหมดอายุ' }}
                    </span>
                  </td>
                  <td class="small">{{ formatCourseTarget(c) }}</td>
                  <td class="text-center">
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-primary me-1"
                      @click="openCourseModal(c)"
                      title="แก้ไข"
                    >
                      <i class="bi bi-pencil"></i>
                    </button>
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-danger"
                      @click="deleteCourse(c)"
                      title="ลบ"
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
    </div>

    <!-- Modal อัปโหลดใบประกาศ -->
    <div
      v-if="showUploadModal"
      class="modal fade show d-block"
      tabindex="-1"
      style="background-color: rgba(0, 0, 0, 0.5); z-index: 1055"
    >
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header bg-purple text-white border-0">
            <h5 class="modal-title fw-bold">
              <i class="bi bi-cloud-upload me-2"></i>บันทึก / อัปโหลดใบประกาศ
            </h5>
            <button type="button" class="btn-close btn-close-white" @click="showUploadModal = false"></button>
          </div>
          <div class="modal-body p-4">
            <div class="mb-3">
              <label class="form-label small fw-bold">เจ้าหน้าที่ <span class="text-danger">*</span></label>
              <select
                class="form-select"
                v-model="uploadForm.person_id"
                :disabled="!isAdmin"
              >
                <option value="" disabled>-- เลือกเจ้าหน้าที่ --</option>
                <option v-for="s in allStaff" :key="'us-' + s.ID" :value="String(s.ID)">
                  {{ s.FULLNAME }} ({{ s.HR_DEPARTMENT_SUB_NAME || '-' }})
                </option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-bold">หลักสูตรที่อบรม <span class="text-danger">*</span></label>
              <select class="form-select" v-model="uploadForm.course_id">
                <option value="" disabled>-- เลือกหลักสูตร --</option>
                <option v-for="c in courses" :key="'uc-' + c.id" :value="c.id">
                  {{ c.course_name }}
                </option>
              </select>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <label class="form-label small fw-bold">วันที่อบรม / ออกใบประกาศ <span class="text-danger">*</span></label>
                <input type="date" class="form-control" v-model="uploadForm.trained_date" />
              </div>
              <div class="col-6">
                <label class="form-label small fw-bold">วันหมดอายุ (เว้นว่าง=คำนวณอัตโนมัติ)</label>
                <input type="date" class="form-control" v-model="uploadForm.expire_date" />
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-bold">ไฟล์ใบประกาศ (รูปภาพ JPG/PNG หรือ PDF)</label>
              <input
                ref="certFileInput"
                type="file"
                class="form-control"
                accept="image/*,application/pdf"
                @change="uploadForm.file = $event.target.files?.[0] || null"
              />
            </div>
            <div class="mb-0">
              <label class="form-label small fw-bold">หมายเหตุ / หน่วยงานผู้จัดอบรม</label>
              <input type="text" class="form-control" v-model="uploadForm.note" placeholder="เช่น สสจ.อำนาจเจริญ / อบรมออนไลน์" />
            </div>
          </div>
          <div class="modal-footer border-0">
            <button type="button" class="btn btn-light rounded-pill px-4" @click="showUploadModal = false">ยกเลิก</button>
            <button
              type="button"
              class="btn btn-primary rounded-pill px-4 fw-semibold"
              :disabled="savingUpload"
              @click="submitUpload"
            >
              <span v-if="savingUpload" class="spinner-border spinner-border-sm me-1"></span>
              บันทึกใบประกาศ
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal ตั้งค่าหัวข้อใบประกาศ -->
    <div
      v-if="showCourseModal"
      class="modal fade show d-block"
      tabindex="-1"
      style="background-color: rgba(0, 0, 0, 0.5); z-index: 1055"
    >
      <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header bg-primary text-white border-0">
            <h5 class="modal-title fw-bold">
              {{ courseForm.id ? 'แก้ไขหัวข้อใบประกาศ' : 'เพิ่มหัวข้อใบประกาศใหม่' }}
            </h5>
            <button type="button" class="btn-close btn-close-white" @click="showCourseModal = false"></button>
          </div>
          <div class="modal-body p-4">
            <div class="mb-3">
              <label class="form-label small fw-bold">ชื่อหัวข้อใบประกาศ / หลักสูตร <span class="text-danger">*</span></label>
              <input type="text" class="form-control" v-model="courseForm.course_name" placeholder="เช่น การช่วยชีวิตขั้นพื้นฐาน (CPR)" />
            </div>
            <div class="mb-3">
              <label class="form-label small fw-bold">รายละเอียดเพิ่มเติม</label>
              <input type="text" class="form-control" v-model="courseForm.description" placeholder="คำอธิบายสั้นๆ..." />
            </div>
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label small fw-bold">อายุใบประกาศ / รอบทบทวน (เดือน)</label>
                <select class="form-select" v-model.number="courseForm.validity_months">
                  <option :value="12">ทุก 1 ปี (12 เดือน)</option>
                  <option :value="24">ทุก 2 ปี (24 เดือน)</option>
                  <option :value="36">ทุก 3 ปี (36 เดือน)</option>
                  <option :value="60">ทุก 5 ปี (60 เดือน)</option>
                  <option :value="0">ครั้งเดียวตลอดชีพ (ไม่มีหมดอายุ)</option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-bold">จำนวนชั่วโมงอบรม</label>
                <input type="number" step="0.5" min="0" class="form-control" v-model.number="courseForm.hours" />
              </div>
            </div>
            <div class="mb-2">
              <label class="form-label small fw-bold">กลุ่มเป้าหมายที่ต้องอบรม</label>
              <div class="d-flex flex-wrap gap-3 mb-2">
                <div class="form-check">
                  <input class="form-check-input" type="radio" id="targetAll" value="all" v-model="courseForm.target_type" />
                  <label class="form-check-label fw-semibold" for="targetAll">ทุกคน (ทั้งโรงพยาบาล)</label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="radio" id="targetHeads" value="heads" v-model="courseForm.target_type" />
                  <label class="form-check-label fw-semibold text-primary" for="targetHeads">เฉพาะหัวหน้า</label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="radio" id="targetDept" value="departments" v-model="courseForm.target_type" />
                  <label class="form-check-label fw-semibold" for="targetDept">เฉพาะบางกลุ่มงาน</label>
                </div>
              </div>

              <!-- เลือกรายชื่อหัวหน้า -->
              <div v-if="courseForm.target_type === 'heads'" class="border rounded-3 p-3 bg-light">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                  <input
                    type="text"
                    class="form-control form-control-sm"
                    style="max-width: 240px"
                    v-model="headSearchQuery"
                    placeholder="ค้นหาชื่อหัวหน้า..."
                  />
                  <div class="d-flex gap-2">
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-primary"
                      @click="autoSelectHeadsByPosition"
                    >
                      <i class="bi bi-magic me-1"></i> เลือกจากตำแหน่งหัวหน้าอัตโนมัติ
                    </button>
                    <span class="badge bg-primary align-self-center">
                      เลือกแล้ว {{ courseForm.target_dept_ids.length }} คน
                    </span>
                  </div>
                </div>
                <div class="row g-2" style="max-height: 200px; overflow-y: auto">
                  <div v-for="s in filteredHeadCandidates" :key="'hd-' + s.ID" class="col-md-6">
                    <div class="form-check">
                      <input
                        class="form-check-input"
                        type="checkbox"
                        :id="'headChk-' + s.ID"
                        :value="String(s.ID)"
                        v-model="courseForm.target_dept_ids"
                      />
                      <label class="form-check-label small" :for="'headChk-' + s.ID">
                        {{ s.FULLNAME }}
                        <span v-if="s.HR_POSITION_NAME" class="text-muted">({{ s.HR_POSITION_NAME }})</span>
                      </label>
                    </div>
                  </div>
                </div>
                <div class="form-text mt-1">
                  * หากไม่ติ๊กเลือก ระบบจะนับจากตำแหน่งที่มีคำว่า "หัวหน้า / ผู้อำนวยการ" ให้อัตโนมัติ
                </div>
              </div>

              <!-- เลือกเฉพาะบางกลุ่มงาน -->
              <div v-if="courseForm.target_type === 'departments'" class="border rounded-3 p-3 bg-light" style="max-height: 200px; overflow-y: auto">
                <div class="row g-2">
                  <div v-for="d in departments" :key="'cd-' + d.HR_DEPARTMENT_SUB_ID" class="col-md-6">
                    <div class="form-check">
                      <input
                        class="form-check-input"
                        type="checkbox"
                        :id="'deptChk-' + d.HR_DEPARTMENT_SUB_ID"
                        :value="String(d.HR_DEPARTMENT_SUB_ID)"
                        v-model="courseForm.target_dept_ids"
                      />
                      <label class="form-check-label small" :for="'deptChk-' + d.HR_DEPARTMENT_SUB_ID">
                        {{ d.HR_DEPARTMENT_SUB_NAME }}
                      </label>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer border-0">
            <button type="button" class="btn btn-light rounded-pill px-4" @click="showCourseModal = false">ยกเลิก</button>
            <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold" :disabled="savingCourse" @click="saveCourse">
              <span v-if="savingCourse" class="spinner-border spinner-border-sm me-1"></span>
              บันทึกหลักสูตร
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal ดูไฟล์ใบประกาศ -->
    <div
      v-if="previewCert"
      class="modal fade show d-block"
      tabindex="-1"
      style="background-color: rgba(0, 0, 0, 0.65); z-index: 1060"
      @click.self="previewCert = null"
    >
      <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header bg-light border-bottom">
            <div>
              <h5 class="modal-title fw-bold mb-0">{{ previewCertTitle }}</h5>
              <div class="small text-muted">
                {{ previewCert.person_name }} · อบรมวันที่ {{ formatThaiDate(previewCert.trained_date) }}
              </div>
            </div>
            <div class="d-flex gap-2">
              <a :href="previewCert.file_url" target="_blank" class="btn btn-sm btn-primary rounded-pill px-3">
                <i class="bi bi-box-arrow-up-right me-1"></i> เปิดเต็มจอ / ดาวน์โหลด
              </a>
              <button type="button" class="btn-close" @click="previewCert = null"></button>
            </div>
          </div>
          <div class="modal-body text-center p-4 bg-light">
            <iframe
              v-if="isPdfUrl(previewCert.file_url)"
              :src="previewCert.file_url"
              style="width: 100%; height: 70vh; border: none"
            ></iframe>
            <img
              v-else
              :src="previewCert.file_url"
              class="img-fluid rounded shadow-sm bg-white"
              style="max-height: 70vh"
              alt="certificate"
            />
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
  name: 'TrainingCertificatesView',
  data() {
    return {
      loading: false,
      activeTab: 'my',
      currentUser: null,
      isSystemAdmin: false,
      allStaff: [],
      departments: [],
      courses: [],
      certificates: [],
      filterDeptId: '',
      filterStatus: 'all',
      searchQuery: '',
      headSearchQuery: '',
      showUploadModal: false,
      savingUpload: false,
      uploadForm: {
        person_id: '',
        course_id: '',
        trained_date: new Date().toISOString().slice(0, 10),
        expire_date: '',
        file: null,
        note: ''
      },
      showCourseModal: false,
      savingCourse: false,
      courseForm: {
        id: 0,
        course_name: '',
        description: '',
        validity_months: 12,
        hours: 0,
        target_type: 'all',
        target_dept_ids: [],
        is_required: true
      },
      previewCert: null,
      previewCertTitle: ''
    };
  },
  computed: {
    isAdmin() {
      const role = String(localStorage.getItem('user_role') || '').toLowerCase();
      return this.isSystemAdmin || role === 'admin' || role === 'administrator';
    },
    filteredHeadCandidates() {
      const q = this.headSearchQuery.trim().toLowerCase();
      if (!q) return this.allStaff || [];
      return (this.allStaff || []).filter(
        (s) =>
          String(s.FULLNAME || '').toLowerCase().includes(q) ||
          String(s.HR_POSITION_NAME || '').toLowerCase().includes(q)
      );
    },
    myCourseRows() {
      const pid = String(this.currentUser?.ID || '');
      return this.courses
        .filter((c) => this.isCourseRequiredForPerson(c, this.currentUser))
        .map((c) => {
          const cert = this.getLatestCert(pid, c.id);
          return {
            course: c,
            cert,
            statusInfo: this.evaluateCertStatus(cert)
          };
        });
    },
    mySummary() {
      const total = this.myCourseRows.length;
      const passed = this.myCourseRows.filter((r) => r.statusInfo.isPassed).length;
      return { total, passed };
    },
    matrixRows() {
      const q = this.searchQuery.trim().toLowerCase();
      const rows = (this.allStaff || [])
        .filter((s) => {
          if (this.filterDeptId && String(s.HR_DEPARTMENT_SUB_ID) !== String(this.filterDeptId)) {
            return false;
          }
          if (q && !String(s.FULLNAME || '').toLowerCase().includes(q)) {
            return false;
          }
          return true;
        })
        .map((person) => {
          const pid = String(person.ID || '');
          let requiredCount = 0;
          let passedCount = 0;
          let hasExpiring = false;
          const cells = this.courses.map((c) => {
            const required = this.isCourseRequiredForPerson(c, person);
            if (!required) return { course: c, required: false, cert: null, statusInfo: null };
            requiredCount++;
            const cert = this.getLatestCert(pid, c.id);
            const statusInfo = this.evaluateCertStatus(cert);
            if (statusInfo.isPassed) passedCount++;
            if (statusInfo.key === 'expiring') hasExpiring = true;
            return { course: c, required: true, cert, statusInfo };
          });
          return { person, cells, requiredCount, passedCount, hasExpiring };
        });

      if (this.filterStatus === 'complete') {
        return rows.filter((r) => r.requiredCount > 0 && r.passedCount >= r.requiredCount);
      }
      if (this.filterStatus === 'incomplete') {
        return rows.filter((r) => r.passedCount < r.requiredCount);
      }
      return rows;
    },
    matrixKpi() {
      const total = this.matrixRows.length;
      const completeCount = this.matrixRows.filter((r) => r.requiredCount > 0 && r.passedCount >= r.requiredCount).length;
      const expiringCount = this.matrixRows.filter((r) => r.hasExpiring).length;
      const incompleteCount = total - completeCount;
      const completePct = total > 0 ? Math.round((completeCount / total) * 100) : 0;
      return { completeCount, expiringCount, incompleteCount, completePct };
    }
  },
  async mounted() {
    await this.loadAllData();
  },
  methods: {
    authHeaders() {
      const token = localStorage.getItem('user_token');
      return token ? { Authorization: `Bearer ${token}` } : {};
    },
    async loadAllData() {
      this.loading = true;
      try {
        const [meRes, deptRes, staffRes, trRes] = await Promise.all([
          axios.get('/api-hosoffice/get_user_profile.php').catch(() => null),
          axios.get('/api-hosoffice/departments.php').catch(() => null),
          axios.get('/api-hosoffice/get_all_staff.php').catch(() => null),
          axios.get('/api-digital/training/api.php?action=init').catch(() => null)
        ]);
        if (Array.isArray(deptRes?.data?.data)) this.departments = deptRes.data.data;
        else if (Array.isArray(deptRes?.data)) this.departments = deptRes.data;

        if (Array.isArray(staffRes?.data?.data)) this.allStaff = staffRes.data.data;
        else if (Array.isArray(staffRes?.data)) this.allStaff = staffRes.data;

        const profile = meRes?.data?.user || meRes?.data?.data || meRes?.data || {};
        const uid = String(
          profile.id || profile.user_id || profile.ID || localStorage.getItem('user_id') || ''
        );
        const perms = String(profile.access_user || '').split(':');
        this.isSystemAdmin = perms.includes('administrator');

        const matchedStaff =
          this.allStaff.find((s) => uid && String(s.ID) === uid) ||
          this.allStaff.find(
            (s) =>
              String(s.FULLNAME || '').trim() ===
              String(profile.fullname || profile.name || localStorage.getItem('user_name') || '').trim()
          );

        if (matchedStaff) {
          this.currentUser = matchedStaff;
        } else if (uid || localStorage.getItem('user_name')) {
          this.currentUser = {
            ID: uid,
            FULLNAME: profile.fullname || profile.name || profile.FULLNAME || localStorage.getItem('user_name') || '',
            HR_DEPARTMENT_SUB_ID: profile.department_sub_id || profile.HR_DEPARTMENT_SUB_ID || '',
            HR_DEPARTMENT_SUB_NAME: profile.department_sub_name || profile.HR_DEPARTMENT_SUB_NAME || '',
            HR_POSITION_NAME: profile.position_name || profile.HR_POSITION_NAME || ''
          };
          if (uid && !this.allStaff.some((s) => String(s.ID) === uid)) {
            this.allStaff = [this.currentUser, ...this.allStaff];
          }
        }

        if (trRes?.data?.status === 'success') {
          this.courses = trRes.data.courses || [];
          this.certificates = trRes.data.certificates || [];
        }
      } finally {
        this.loading = false;
      }
    },
    isCourseRequiredForPerson(course, person) {
      if (!course || course.target_type === 'all') return true;
      if (course.target_type === 'heads') {
        const pid = String(person?.ID || '');
        try {
          const ids = JSON.parse(course.target_dept_ids || '[]').map(String);
          if (ids.length > 0) {
            return ids.includes(pid);
          }
        } catch {
          // fallback below
        }
        const pos = String(person?.HR_POSITION_NAME || '');
        return pos.includes('หัวหน้า') || pos.includes('ผู้อำนวยการ');
      }
      if (course.target_type === 'departments') {
        const deptId = String(person?.HR_DEPARTMENT_SUB_ID || '');
        try {
          const arr = JSON.parse(course.target_dept_ids || '[]');
          return Array.isArray(arr) && arr.map(String).includes(deptId);
        } catch {
          return false;
        }
      }
      return true;
    },
    autoSelectHeadsByPosition() {
      this.courseForm.target_dept_ids = (this.allStaff || [])
        .filter((s) => {
          const pos = String(s.HR_POSITION_NAME || '');
          return pos.includes('หัวหน้า') || pos.includes('ผู้อำนวยการ');
        })
        .map((s) => String(s.ID));
    },
    getLatestCert(personId, courseId) {
      return this.certificates.find(
        (c) => String(c.person_id) === String(personId) && Number(c.course_id) === Number(courseId)
      );
    },
    evaluateCertStatus(cert) {
      if (!cert) {
        return {
          key: 'missing',
          isPassed: false,
          label: 'ยังไม่อบรม',
          shortLabel: '✕ ขาด',
          badgeCls: 'bg-danger-subtle text-danger border border-danger-subtle',
          btnCls: 'btn-outline-danger'
        };
      }
      if (cert.expire_date) {
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const exp = new Date(cert.expire_date);
        const diffDays = Math.ceil((exp - today) / (1000 * 60 * 60 * 24));
        if (diffDays < 0) {
          return {
            key: 'expired',
            isPassed: false,
            label: 'หมดอายุแล้ว',
            shortLabel: '✕ หมดอายุ',
            badgeCls: 'bg-danger text-white',
            btnCls: 'btn-danger'
          };
        }
        if (diffDays <= 60) {
          return {
            key: 'expiring',
            isPassed: true,
            label: `ใกล้หมดอายุ (${diffDays} วัน)`,
            shortLabel: '⚠ ใกล้หมด',
            badgeCls: 'bg-warning text-dark',
            btnCls: 'btn-warning text-dark'
          };
        }
      }
      return {
        key: 'valid',
        isPassed: true,
        label: 'ผ่านแล้ว',
        shortLabel: '✓ ผ่าน',
        badgeCls: 'bg-success text-white',
        btnCls: 'btn-success'
      };
    },
    formatThaiDate(dateStr) {
      if (!dateStr) return '-';
      const d = new Date(dateStr);
      if (Number.isNaN(d.getTime())) return dateStr;
      return d.toLocaleDateString('th-TH', { day: 'numeric', month: 'short', year: 'numeric' });
    },
    formatCourseTarget(course) {
      if (course.target_type === 'heads') {
        try {
          const ids = JSON.parse(course.target_dept_ids || '[]').map(String);
          if (ids.length > 0) {
            return `เฉพาะหัวหน้า (${ids.length} คน)`;
          }
        } catch {
          // ignore
        }
        return 'เฉพาะหัวหน้า (ตามตำแหน่ง)';
      }
      if (course.target_type !== 'departments') return 'ทุกคน (ทั้งโรงพยาบาล)';
      try {
        const ids = JSON.parse(course.target_dept_ids || '[]').map(String);
        const names = this.departments
          .filter((d) => ids.includes(String(d.HR_DEPARTMENT_SUB_ID)))
          .map((d) => d.HR_DEPARTMENT_SUB_NAME);
        return names.length > 0 ? names.join(', ') : 'เฉพาะบางกลุ่มงาน';
      } catch {
        return 'เฉพาะบางกลุ่มงาน';
      }
    },
    openUploadModal(person = null, courseId = '') {
      const target = person || this.currentUser;
      this.uploadForm = {
        person_id: target?.ID ? String(target.ID) : String(localStorage.getItem('user_id') || ''),
        course_id: courseId || (this.courses[0]?.id || ''),
        trained_date: new Date().toISOString().slice(0, 10),
        expire_date: '',
        file: null,
        note: ''
      };
      if (this.$refs.certFileInput) this.$refs.certFileInput.value = '';
      this.showUploadModal = true;
    },
    async submitUpload() {
      if (!this.uploadForm.person_id || !this.uploadForm.course_id || !this.uploadForm.trained_date) {
        Swal.fire('กรอกข้อมูลไม่ครบ', 'กรุณาเลือกเจ้าหน้าที่ หลักสูตร และวันที่อบรม', 'warning');
        return;
      }
      const staff =
        this.allStaff.find((s) => String(s.ID) === String(this.uploadForm.person_id)) || this.currentUser;
      this.savingUpload = true;
      try {
        const fd = new FormData();
        fd.append('action', 'upload_certificate');
        fd.append('person_id', this.uploadForm.person_id);
        fd.append('person_name', staff?.FULLNAME || '');
        fd.append('department_id', staff?.HR_DEPARTMENT_SUB_ID || '');
        fd.append('department_name', staff?.HR_DEPARTMENT_SUB_NAME || '');
        fd.append('course_id', this.uploadForm.course_id);
        fd.append('trained_date', this.uploadForm.trained_date);
        fd.append('expire_date', this.uploadForm.expire_date || '');
        fd.append('note', this.uploadForm.note || '');
        if (this.uploadForm.file) {
          fd.append('file', this.uploadForm.file);
        }
        const res = await axios.post('/api-digital/training/api.php', fd, {
          headers: { ...this.authHeaders(), 'Content-Type': 'multipart/form-data' }
        });
        if (res.data?.status === 'success') {
          this.showUploadModal = false;
          await this.loadAllData();
          Swal.fire({ icon: 'success', title: 'บันทึกใบประกาศเรียบร้อย', timer: 1300, showConfirmButton: false });
        } else {
          Swal.fire('ไม่สำเร็จ', res.data?.message || 'บันทึกไม่สำเร็จ', 'error');
        }
      } catch (err) {
        Swal.fire('ไม่สำเร็จ', err.response?.data?.message || 'เกิดข้อผิดพลาด', 'error');
      } finally {
        this.savingUpload = false;
      }
    },
    async deleteCertificate(cert) {
      const conf = await Swal.fire({
        title: 'ยืนยันการลบใบประกาศ?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'ลบ',
        cancelButtonText: 'ยกเลิก'
      });
      if (!conf.isConfirmed) return;
      await axios.post(
        '/api-digital/training/api.php',
        { action: 'delete_certificate', id: cert.id },
        { headers: this.authHeaders() }
      );
      await this.loadAllData();
    },
    openCourseModal(course = null) {
      if (course) {
        let deptIds = [];
        try {
          deptIds = JSON.parse(course.target_dept_ids || '[]').map(String);
        } catch {
          deptIds = [];
        }
        this.courseForm = {
          id: course.id,
          course_name: course.course_name,
          description: course.description || '',
          validity_months: Number(course.validity_months || 0),
          hours: Number(course.hours || 0),
          target_type: course.target_type || 'all',
          target_dept_ids: deptIds,
          is_required: Boolean(Number(course.is_required ?? 1))
        };
      } else {
        this.courseForm = {
          id: 0,
          course_name: '',
          description: '',
          validity_months: 12,
          hours: 0,
          target_type: 'all',
          target_dept_ids: [],
          is_required: true
        };
      }
      this.showCourseModal = true;
    },
    async saveCourse() {
      if (!this.courseForm.course_name.trim()) {
        Swal.fire('กรอกข้อมูลไม่ครบ', 'กรุณาระบุชื่อหลักสูตร', 'warning');
        return;
      }
      this.savingCourse = true;
      try {
        const res = await axios.post(
          '/api-digital/training/api.php',
          { action: 'save_course', ...this.courseForm },
          { headers: this.authHeaders() }
        );
        if (res.data?.status === 'success') {
          this.showCourseModal = false;
          await this.loadAllData();
        } else {
          Swal.fire('ไม่สำเร็จ', res.data?.message || 'บันทึกไม่สำเร็จ', 'error');
        }
      } finally {
        this.savingCourse = false;
      }
    },
    async deleteCourse(course) {
      const conf = await Swal.fire({
        title: `ลบหลักสูตร "${course.course_name}"?`,
        text: 'ใบประกาศที่ผูกกับหลักสูตรนี้จะถูกลบด้วย',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'ลบหลักสูตร',
        cancelButtonText: 'ยกเลิก'
      });
      if (!conf.isConfirmed) return;
      await axios.post(
        '/api-digital/training/api.php',
        { action: 'delete_course', id: course.id },
        { headers: this.authHeaders() }
      );
      await this.loadAllData();
    },
    openPreviewModal(cert, courseTitle) {
      this.previewCert = cert;
      this.previewCertTitle = courseTitle;
    },
    isPdfUrl(url) {
      return String(url || '').toLowerCase().endsWith('.pdf');
    },
    exportMatrixExcel() {
      const rows = this.matrixRows.map((r) => {
        const obj = {
          'ชื่อ - สกุล': r.person.FULLNAME,
          'กลุ่มงาน': r.person.HR_DEPARTMENT_SUB_NAME || '-'
        };
        for (const cell of r.cells) {
          obj[cell.course.course_name] = !cell.required ? '-' : cell.statusInfo.shortLabel;
        }
        obj['ความครบถ้วน'] = `${r.passedCount}/${r.requiredCount}`;
        return obj;
      });
      const ws = XLSX.utils.json_to_sheet(rows);
      const wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, 'TrainingCompliance');
      XLSX.writeFile(wb, `ติดตามการอบรมเจ้าหน้าที่_${new Date().toISOString().slice(0, 10)}.xlsx`);
    }
  }
};
</script>

<style scoped>
.text-purple {
  color: #6f42c1 !important;
}

.bg-purple {
  background-color: #6f42c1 !important;
}

.sticky-name-col {
  position: sticky;
  left: 0;
  z-index: 3;
  min-width: 220px;
  box-shadow: 2px 0 6px rgba(15, 23, 42, 0.05);
}
</style>

