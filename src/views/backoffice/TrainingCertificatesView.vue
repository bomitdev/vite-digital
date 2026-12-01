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
          <li v-if="isAdmin" class="nav-item">
            <button
              type="button"
              class="nav-link rounded-pill fw-semibold"
              :class="activeTab === 'matrix' ? 'active bg-purple text-white' : 'text-secondary bg-light'"
              @click="activeTab = 'matrix'"
            >
              <i class="bi bi-grid-3x3-gap-fill me-1"></i> ติดตามความครบถ้วน (Matrix)
            </button>
          </li>
          <li v-if="isAdmin" class="nav-item">
            <button
              type="button"
              class="nav-link rounded-pill fw-semibold"
              :class="activeTab === 'courses' ? 'active bg-purple text-white' : 'text-secondary bg-light'"
              @click="activeTab = 'courses'"
            >
              <i class="bi bi-sliders me-1"></i> หัวข้อใบประกาศ / หลักสูตร
            </button>
          </li>
          <li v-if="isAdmin" class="nav-item">
            <button
              type="button"
              class="nav-link rounded-pill fw-semibold"
              :class="activeTab === 'assign' ? 'active bg-purple text-white' : 'text-secondary bg-light'"
              @click="activeTab = 'assign'"
            >
              <i class="bi bi-people-fill me-1"></i> กำหนดหมวดให้บุคลากร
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
      <!-- Summary Header Card -->
      <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 p-md-4">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div class="d-flex align-items-center gap-3">
              <div class="my-avatar-box rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0">
                <i class="bi bi-person-check-fill fs-4"></i>
              </div>
              <div>
                <h5 class="fw-bold mb-0 text-dark">
                  {{ currentUser?.FULLNAME || 'ผู้ใช้งาน' }}
                </h5>
                <div class="small text-muted">
                  {{ currentUser?.HR_POSITION_NAME ? currentUser.HR_POSITION_NAME + ' · ' : '' }}{{ currentUser?.HR_DEPARTMENT_SUB_NAME || '-' }}
                </div>
              </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-3">
              <div class="d-flex align-items-center bg-light border rounded-3 px-2 py-1">
                <i class="bi bi-calendar3 text-muted me-2"></i>
                <select
                  class="form-select form-select-sm border-0 bg-transparent fw-semibold text-dark py-1 pe-4"
                  style="width: auto; box-shadow: none"
                  v-model.number="selectedFiscalYear"
                >
                  <option v-for="yr in fiscalYearOptions" :key="'mfy-' + yr" :value="yr">ปีงบ {{ yr }}</option>
                </select>
              </div>
              <div class="bg-light border rounded-3 px-3 py-2" style="min-width: 210px">
                <div class="d-flex justify-content-between align-items-center small mb-1">
                  <span class="text-muted fw-semibold">ความครบถ้วน</span>
                  <span class="fw-bold text-success">{{ mySummary.passed }} / {{ mySummary.total }} หลักสูตร</span>
                </div>
                <div class="progress" style="height: 6px">
                  <div
                    class="progress-bar bg-success rounded-pill"
                    :style="{ width: (mySummary.total > 0 ? Math.round((mySummary.passed / mySummary.total) * 100) : 0) + '%' }"
                  ></div>
                </div>
              </div>
            </div>
          </div>

          <div v-if="myFilterCategoryOptions.length > 0" class="d-flex flex-wrap gap-2 pt-2 border-top">
            <button
              type="button"
              class="btn btn-sm rounded-pill px-3"
              :class="myFilterCategory === '' ? 'btn-purple text-white shadow-sm' : 'btn-outline-secondary'"
              @click="myFilterCategory = ''"
            >
              ทุกหมวดหมู่
            </button>
            <button
              v-for="cat in myFilterCategoryOptions"
              :key="'mcat-' + cat"
              type="button"
              class="btn btn-sm rounded-pill px-3"
              :class="myFilterCategory === cat ? 'btn-purple text-white shadow-sm' : 'btn-outline-secondary'"
              @click="myFilterCategory = cat"
            >
              {{ cat }}
            </button>
          </div>
        </div>
      </div>

      <div v-if="myCourseRows.length === 0" class="card border-0 shadow-sm rounded-4">
        <div class="card-body text-center py-5 text-muted">
          <i class="bi bi-journal-x fs-1 d-block mb-2 opacity-50"></i>
          ยังไม่มีหลักสูตรบังคับที่กำหนดไว้สำหรับปีงบ {{ selectedFiscalYear }}
        </div>
      </div>

      <div v-else class="d-flex flex-column gap-4">
        <div
          v-for="grp in myGroupedByCategory"
          :key="'my-grp-' + grp.category"
          class="card border-0 shadow-sm rounded-4 overflow-hidden"
        >
          <div
            class="cat-banner text-white px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2"
            :class="'cat-banner--' + getCategoryColor(grp.category)"
          >
            <div class="d-flex align-items-center gap-3">
              <div class="cat-banner-icon rounded-3 d-flex align-items-center justify-content-center">
                <i class="bi" :class="getCategoryIcon(getCategoryColor(grp.category))"></i>
              </div>
              <div>
                <div class="fw-bold fs-6">{{ grp.category }}</div>
                <div class="small opacity-90">ผ่านแล้ว {{ grp.passedCount }} / {{ grp.rows.length }} หลักสูตร</div>
              </div>
            </div>
            <span class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-2 fw-semibold">
              {{ grp.rows.length > 0 ? Math.round((grp.passedCount / grp.rows.length) * 100) : 0 }}%
            </span>
          </div>

          <div class="card-body p-3 p-md-4 bg-light-subtle">
            <div class="row g-3 align-items-start">
              <div v-for="row in grp.rows" :key="'my-c-' + grp.category + '-' + row.course.id" class="col-12 col-xl-6">
                <div
                  class="card border-0 rounded-4 shadow-sm bg-white my-course-card"
                  :class="
                    row.statusInfo.isPassed
                      ? 'status-stripe--passed'
                      : row.statusInfo.key === 'partial'
                      ? 'status-stripe--partial'
                      : 'status-stripe--missing'
                  "
                >
                  <div class="card-body p-3 p-md-4">
                    <div class="d-flex flex-column flex-sm-row gap-3 align-items-start">
                      <!-- ข้อมูลหลักสูตรทางซ้าย -->
                      <div class="flex-grow-1 min-w-0 w-100">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                          <div class="min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                              <span class="badge rounded-pill" :class="getCourseTypeBadgeClass(row.course.course_type)">
                                {{ getCourseTypeLabel(row.course.course_type) }}
                              </span>
                              <span v-if="Number(row.course.hours) > 0" class="badge bg-light text-dark border">
                                {{ row.course.hours }} ชม.
                              </span>
                              <span class="badge bg-info-subtle text-info-emphasis border">
                                {{ Number(row.course.validity_months) > 0 ? `ทุก ${row.course.validity_months} เดือน` : 'ตลอดชีพ' }}
                              </span>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">{{ row.course.course_name }}</h6>
                          </div>
                          <span class="badge rounded-pill flex-shrink-0 px-2 py-1" :class="row.statusInfo.badgeCls">
                            {{ row.statusInfo.label }}
                          </span>
                        </div>

                        <div v-if="row.course.description" class="small text-muted mb-1">
                          {{ row.course.description }}
                        </div>
                        <div v-if="row.course.course_note" class="small text-secondary bg-light rounded-3 px-2 py-1 mb-2" style="white-space: pre-line">
                          {{ row.course.course_note }}
                        </div>

                        <div class="small text-secondary d-flex flex-wrap gap-3 mb-2">
                          <span v-if="row.course.provider">
                            <i class="bi bi-building me-1"></i>{{ row.course.provider }}
                          </span>
                          <span v-if="row.cert">
                            <i class="bi bi-calendar-check me-1 text-success"></i>อบรม: <strong>{{ formatThaiDate(row.cert.trained_date) }}</strong>
                          </span>
                          <span v-if="row.cert?.expire_date">
                            <i class="bi bi-calendar-x me-1 text-danger"></i>หมดอายุ: <strong>{{ formatThaiDate(row.cert.expire_date) }}</strong>
                          </span>
                          <a
                            v-for="(lnk, lIdx) in parseCourseLinks(row.course.course_url)"
                            :key="'my-lnk-' + row.course.id + '-' + lIdx"
                            :href="lnk.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="text-decoration-none fw-semibold"
                          >
                            <i class="bi bi-box-arrow-up-right me-1"></i>{{ lnk.label || (parseCourseLinks(row.course.course_url).length > 1 ? `ลิงก์เข้าเรียน ${lIdx + 1}` : 'เข้าเรียน') }}
                          </a>
                        </div>

                        <!-- กรณีมีหลายไฟล์ (เช่น 4 ไฟล์): แสดง Progress + ตารางย่อย 2 คอลัมน์กะทัดรัด -->
                        <div v-if="row.requiredFiles > 1" class="mt-2 mb-3">
                          <div class="d-flex justify-content-between align-items-center small mb-1">
                            <span class="text-muted fw-semibold">ความคืบหน้าไฟล์ใบประกาศ</span>
                            <span class="fw-bold text-primary">{{ row.validCount }} / {{ row.requiredFiles }} ไฟล์</span>
                          </div>
                          <div class="progress mb-2" style="height: 6px">
                            <div
                              class="progress-bar bg-primary rounded-pill"
                              :style="{ width: Math.min(100, Math.round((row.validCount / row.requiredFiles) * 100)) + '%' }"
                            ></div>
                          </div>
                          <div class="row g-2">
                            <div
                              v-for="sub in row.subSlots"
                              :key="'sub-' + row.course.id + '-' + sub.slotIndex"
                              class="col-12 col-md-6"
                            >
                              <div class="border rounded-3 p-2 bg-light d-flex align-items-center justify-content-between gap-2 h-100">
                                <div class="min-w-0 flex-grow-1">
                                  <div class="d-flex align-items-center gap-1">
                                    <span class="badge bg-purple-subtle text-purple border" style="font-size: 0.68rem">{{ sub.slotIndex }}</span>
                                    <span class="small fw-semibold text-dark text-truncate" :title="sub.title">{{ sub.title }}</span>
                                  </div>
                                  <div class="mt-1">
                                    <span v-if="sub.cert" class="badge rounded-pill" :class="sub.statusInfo.badgeCls" style="font-size: 0.65rem">
                                      {{ sub.statusInfo.label }}
                                    </span>
                                    <span v-else class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill" style="font-size: 0.65rem">
                                      ยังไม่อบรม
                                    </span>
                                  </div>
                                </div>
                                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                  <template v-if="sub.cert?.file_url">
                                    <div
                                      class="border rounded-2 overflow-hidden bg-white"
                                      style="width: 52px; height: 38px; cursor: pointer"
                                      title="คลิกเพื่อดูภาพขยายใหญ่"
                                      @click="openPreviewModal(sub.cert, row.course.course_name + ' - ' + sub.title)"
                                    >
                                      <iframe
                                        v-if="isPdfUrl(sub.cert.file_url)"
                                        :src="sub.cert.file_url + '#toolbar=0&navpanes=0&scrollbar=0'"
                                        class="w-100 h-100 border-0"
                                        style="pointer-events: none"
                                      ></iframe>
                                      <img
                                        v-else
                                        :src="sub.cert.file_url"
                                        class="w-100 h-100"
                                        style="object-fit: cover"
                                        alt="sub cert"
                                      />
                                    </div>
                                    <button
                                      type="button"
                                      class="btn btn-sm btn-outline-danger rounded-2 px-1 py-0"
                                      title="ลบไฟล์นี้"
                                      @click="deleteCertificate(sub.cert)"
                                    >
                                      <i class="bi bi-x"></i>
                                    </button>
                                  </template>
                                  <button
                                    v-else
                                    type="button"
                                    class="btn btn-sm btn-success rounded-pill px-2 py-1"
                                    style="font-size: 0.72rem"
                                    @click="openUploadModal(currentUser, row.course.id, sub.slotIndex, sub.title)"
                                  >
                                    <i class="bi bi-upload me-1"></i>แนบ
                                  </button>
                                </div>
                              </div>
                            </div>
                          </div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2 pt-2 border-top">
                          <button
                            v-if="row.cert?.file_url && row.requiredFiles <= 1"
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
                            <i class="bi bi-upload me-1"></i>
                            {{
                              row.requiredFiles > 1
                                ? '+ แนบหลายไฟล์พร้อมกัน'
                                : row.cert
                                ? 'อัปโหลดใหม่'
                                : 'ส่งใบประกาศ'
                            }}
                          </button>
                          <button
                            v-if="row.cert && row.requiredFiles <= 1"
                            type="button"
                            class="btn btn-sm btn-outline-danger rounded-pill px-2 ms-auto"
                            @click="deleteCertificate(row.cert)"
                            title="ลบใบประกาศนี้"
                          >
                            <i class="bi bi-trash"></i>
                          </button>
                        </div>
                      </div>

                      <!-- ภาพตัวอย่างใบประกาศขนาดกะทัดรัด (สำหรับหลักสูตร 1 ไฟล์) -->
                      <div
                        v-if="row.requiredFiles <= 1 && row.fileCerts.length > 0"
                        class="flex-shrink-0"
                        style="width: 156px"
                      >
                        <div
                          class="position-relative w-100 border rounded-3 overflow-hidden bg-light shadow-xs"
                          style="height: 112px; cursor: pointer"
                          title="คลิกเพื่อดูภาพขยายใหญ่"
                          @click="openPreviewModal(row.fileCerts[0], row.course.course_name)"
                        >
                          <iframe
                            v-if="isPdfUrl(row.fileCerts[0].file_url)"
                            :src="row.fileCerts[0].file_url + '#toolbar=0&navpanes=0&scrollbar=0'"
                            class="w-100 h-100 border-0"
                            style="pointer-events: none"
                          ></iframe>
                          <img
                            v-else
                            :src="row.fileCerts[0].file_url"
                            class="w-100 h-100"
                            style="object-fit: cover"
                            alt="certificate thumbnail"
                          />
                          <span
                            class="position-absolute bottom-0 end-0 m-1 badge bg-dark bg-opacity-75 text-white"
                            style="font-size: 0.65rem"
                          >
                            <i class="bi bi-arrows-fullscreen me-1"></i>ขยาย
                          </span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 2: ติดตามความครบถ้วน (Compliance Matrix) -->
    <div v-else-if="isAdmin && activeTab === 'matrix'">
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
            <div class="col-md-3">
              <label class="form-label small fw-bold text-secondary mb-1">หมวดหมู่ใบประกาศ</label>
              <select class="form-select" v-model="filterCategory">
                <option value="">ทุกหมวดหมู่</option>
                <option v-for="cat in courseCategories" :key="'fcat-' + cat" :value="cat">
                  {{ cat }}
                </option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-bold text-secondary mb-1">กลุ่มงาน / หน่วยงาน</label>
              <select class="form-select" v-model="filterDeptId">
                <option value="">ทั้งหมด (ทุกกลุ่มงาน)</option>
                <option v-for="d in departments" :key="d.HR_DEPARTMENT_SUB_ID" :value="String(d.HR_DEPARTMENT_SUB_ID)">
                  {{ d.HR_DEPARTMENT_SUB_NAME }}
                </option>
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label small fw-bold text-secondary mb-1">สถานะความครบถ้วน</label>
              <select class="form-select" v-model="filterStatus">
                <option value="all">ทั้งหมด</option>
                <option value="complete">ครบทุกหลักสูตรแล้ว</option>
                <option value="incomplete">ยังไม่ครบ / หมดอายุ</option>
              </select>
            </div>
            <div class="col-md-2">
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
                  v-for="c in filteredMatrixCourses"
                  :key="'ch-' + c.id"
                  class="text-center small"
                  style="min-width: 130px"
                >
                  <div class="d-flex flex-wrap justify-content-center gap-1 mb-1">
                    <span
                      v-for="cat in parseCategories(c.category)"
                      :key="'mth-cat-' + c.id + '-' + cat"
                      class="text-purple"
                      style="font-size: 0.68rem"
                    >
                      [{{ cat }}]
                    </span>
                  </div>
                  <div>{{ c.course_name }}</div>
                  <div class="text-muted fw-normal" style="font-size: 0.72rem">
                    {{ Number(c.validity_months) > 0 ? `ทุก ${c.validity_months} เดือน` : 'ตลอดชีพ' }}
                  </div>
                </th>
                <th class="text-center bg-light" style="min-width: 90px">ความครบ</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="filteredMatrixCourses.length === 0">
                <td colspan="2" class="text-center py-5 text-muted">
                  ยังไม่มีหลักสูตรในหมวดหมู่นี้
                </td>
              </tr>
              <tr v-else-if="matrixRows.length === 0">
                <td :colspan="filteredMatrixCourses.length + 2" class="text-center py-5 text-muted">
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

    <!-- TAB 3: ตั้งค่าหมวด / หลักสูตร -->
    <div v-else-if="isAdmin && activeTab === 'courses'">
      <!-- Top Header Card -->
      <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body p-3 p-md-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div class="d-flex align-items-center gap-3">
            <div class="settings-icon-box rounded-3 d-flex align-items-center justify-content-center text-white">
              <i class="bi bi-gear-fill fs-5"></i>
            </div>
            <div>
              <h5 class="fw-bold mb-0 text-dark">ตั้งค่าหมวด / หลักสูตร</h5>
              <div class="text-muted small">กำหนดหมวดผู้เรียนและหลักสูตรบังคับของแต่ละหมวด แยกตามปีงบประมาณ</div>
            </div>
          </div>

          <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="d-flex align-items-center bg-light border rounded-3 px-2 py-1">
              <i class="bi bi-calendar3 text-muted me-2"></i>
              <select
                class="form-select form-select-sm border-0 bg-transparent fw-semibold text-dark py-1 pe-4"
                style="width: auto; box-shadow: none"
                v-model.number="selectedFiscalYear"
              >
                <option v-for="yr in fiscalYearOptions" :key="'fy-' + yr" :value="yr">ปีงบ {{ yr }}</option>
              </select>
            </div>
            <button
              type="button"
              class="btn btn-dark rounded-3 px-3 py-2 fw-semibold d-flex align-items-center gap-2"
              @click="copyFiscalYear"
            >
              <i class="bi bi-copy"></i>
              <span>คัดลอกไปปีงบอื่น</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Sub-tabs + Add Course button -->
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap gap-2">
          <button
            type="button"
            class="btn rounded-3 px-3 py-2 fw-semibold d-flex align-items-center gap-2"
            :class="coursesSubTab === 'courses' ? 'btn-indigo text-white shadow-sm' : 'btn-white border text-dark'"
            @click="coursesSubTab = 'courses'"
          >
            <i class="bi bi-book"></i>
            <span>หลักสูตร ({{ fiscalCourses.length }})</span>
          </button>
          <button
            type="button"
            class="btn rounded-3 px-3 py-2 fw-semibold d-flex align-items-center gap-2"
            :class="coursesSubTab === 'categories' ? 'btn-indigo text-white shadow-sm' : 'btn-white border text-dark'"
            @click="coursesSubTab = 'categories'"
          >
            <i class="bi bi-tags"></i>
            <span>หมวดผู้เรียน ({{ managedCategories.length }})</span>
          </button>
        </div>

        <button
          type="button"
          class="btn btn-indigo text-white rounded-3 px-3 py-2 fw-semibold shadow-sm"
          @click="openCourseModal()"
        >
          <i class="bi bi-plus-lg me-1"></i> เพิ่มหลักสูตร
        </button>
      </div>

      <!-- SUBTAB 1: หลักสูตรแยกตามหมวดผู้เรียน -->
      <div v-if="coursesSubTab === 'courses'" class="d-flex flex-column gap-3">
        <div
          v-for="group in categoryCourseGroups"
          :key="'cat-grp-' + group.name"
          class="card border-0 shadow-sm rounded-4 overflow-hidden"
        >
          <div
            class="cat-banner text-white px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2"
            :class="'cat-banner--' + (group.color || 'blue')"
          >
            <div class="d-flex align-items-center gap-3">
              <div class="cat-banner-icon rounded-3 d-flex align-items-center justify-content-center">
                <i class="bi" :class="getCategoryIcon(group.color)"></i>
              </div>
              <div>
                <div class="fw-bold fs-6">{{ group.name }}</div>
                <div class="small opacity-90">
                  {{ group.courses.length }} หลักสูตร · บังคับ {{ group.requiredCount }}
                </div>
              </div>
            </div>
            <button
              type="button"
              class="btn btn-sm cat-banner-btn rounded-3 px-3 py-1 fw-semibold"
              @click="openCourseModal(null, group.name)"
            >
              <i class="bi bi-plus-lg me-1"></i> เพิ่มในหมวดนี้
            </button>
          </div>

          <div class="card-body p-3 p-md-4 bg-white">
            <div v-if="group.courses.length === 0" class="text-center py-3 text-muted small">
              ยังไม่มีหลักสูตรในหมวดนี้
            </div>
            <div v-else class="d-flex flex-column gap-2">
              <div
                v-for="c in group.courses"
                :key="'grp-c-' + group.name + '-' + c.id"
                class="border rounded-3 p-3 d-flex flex-wrap justify-content-between align-items-center gap-3 bg-light-subtle"
              >
                <div class="flex-grow-1">
                  <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="fw-bold text-dark">{{ c.course_name }}</span>
                    <span
                      class="badge rounded-pill"
                      :class="getCourseTypeBadgeClass(c.course_type)"
                    >
                      {{ getCourseTypeLabel(c.course_type) }}
                    </span>
                    <span v-if="Number(c.is_active ?? 1) === 0" class="badge bg-secondary-subtle text-secondary border">
                      ปิดใช้งาน
                    </span>
                    <span v-if="Number(c.hours) > 0" class="badge bg-light text-dark border">
                      {{ c.hours }} ชม.
                    </span>
                    <span v-if="Number(c.required_files || 1) > 1" class="badge bg-primary-subtle text-primary border border-primary-subtle">
                      แนบ {{ c.required_files }} ไฟล์
                    </span>
                    <span class="badge bg-info-subtle text-info-emphasis border">
                      {{ Number(c.validity_months) > 0 ? `ทุก ${c.validity_months} เดือน` : 'ตลอดชีพ' }}
                    </span>
                  </div>
                  <div class="small text-muted d-flex flex-wrap gap-3">
                    <span v-if="c.provider"><i class="bi bi-building me-1"></i>{{ c.provider }}</span>
                    <span><i class="bi bi-people me-1"></i>{{ formatCourseTarget(c) }}</span>
                    <span v-if="c.description"><i class="bi bi-info-circle me-1"></i>{{ c.description }}</span>
                    <a
                      v-for="(lnk, lIdx) in parseCourseLinks(c.course_url)"
                      :key="'t3-lnk-' + c.id + '-' + lIdx"
                      :href="lnk.url"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="text-decoration-none fw-semibold"
                    >
                      <i class="bi bi-box-arrow-up-right me-1"></i>{{ lnk.label || (parseCourseLinks(c.course_url).length > 1 ? `ลิงก์เข้าเรียน ${lIdx + 1}` : 'ลิงก์เข้าเรียน') }}
                    </a>
                  </div>
                  <div v-if="c.course_note" class="small text-secondary mt-1" style="white-space: pre-line">
                    {{ c.course_note }}
                  </div>
                  <div v-if="parseCategories(c.category).length > 1" class="d-flex flex-wrap gap-1 mt-2">
                    <span
                      v-for="cat in parseCategories(c.category)"
                      :key="'mc-' + c.id + '-' + cat"
                      class="badge bg-purple-subtle text-purple border"
                    >
                      {{ cat }}
                    </span>
                  </div>
                </div>
                <div class="d-flex align-items-center gap-1">
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-primary rounded-3"
                    @click="openCourseModal(c)"
                    title="แก้ไข"
                  >
                    <i class="bi bi-pencil"></i>
                  </button>
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-danger rounded-3"
                    @click="deleteCourse(c)"
                    title="ลบ"
                  >
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- SUBTAB 2: จัดการหมวดผู้เรียน -->
      <div v-else class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
          <div class="row g-2 align-items-center mb-4">
            <div class="col-md-5">
              <input
                type="text"
                class="form-control"
                v-model="newCategoryInput"
                placeholder="พิมพ์ชื่อหมวดผู้เรียนใหม่..."
                @keyup.enter="saveNewCategory"
              />
            </div>
            <div class="col-md-4 d-flex align-items-center gap-2">
              <span class="small text-muted fw-semibold">สีแถบ:</span>
              <button
                v-for="col in categoryColorOptions"
                :key="'new-col-' + col.value"
                type="button"
                class="btn btn-sm rounded-circle p-0 color-dot-btn"
                :class="['color-dot--' + col.value, newCategoryColor === col.value ? 'is-selected' : '']"
                :title="col.label"
                @click="newCategoryColor = col.value"
              ></button>
            </div>
            <div class="col-md-3 text-md-end">
              <button
                type="button"
                class="btn btn-indigo text-white rounded-3 px-3 fw-semibold w-100"
                :disabled="savingCategory"
                @click="saveNewCategory"
              >
                <i class="bi bi-plus-lg me-1"></i> เพิ่มหมวดผู้เรียน
              </button>
            </div>
          </div>

          <div class="list-group">
            <div
              v-for="cat in managedCategories"
              :key="'sub-cat-' + cat.id"
              class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 py-3"
            >
              <div class="d-flex align-items-center gap-3">
                <span class="color-dot-preview rounded-circle" :class="'color-dot--' + (cat.color || 'blue')"></span>
                <span class="fw-semibold text-dark">{{ cat.name }}</span>
              </div>
              <div class="d-flex align-items-center gap-2">
                <select
                  class="form-select form-select-sm"
                  style="width: auto"
                  :value="cat.color || 'blue'"
                  @change="updateCategoryColor(cat, $event.target.value)"
                >
                  <option v-for="col in categoryColorOptions" :key="'opt-' + col.value" :value="col.value">
                    {{ col.label }}
                  </option>
                </select>
                <button
                  type="button"
                  class="btn btn-sm btn-outline-danger rounded-3"
                  @click="deleteManagedCategory(cat)"
                >
                  <i class="bi bi-trash"></i>
                </button>
              </div>
            </div>
            <div v-if="managedCategories.length === 0" class="text-center py-4 text-muted small">
              ยังไม่มีหมวดผู้เรียน
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 4: กำหนดหมวดให้บุคลากร -->
    <div v-else-if="isAdmin && activeTab === 'assign'">
      <!-- Top Header Card -->
      <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body p-3 p-md-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div class="d-flex align-items-center gap-3">
            <div class="assign-icon-box rounded-3 d-flex align-items-center justify-content-center text-white">
              <i class="bi bi-puzzle-fill fs-5"></i>
            </div>
            <div>
              <h5 class="fw-bold mb-0 text-dark">กำหนดหมวดให้บุคลากร</h5>
              <div class="text-muted small">กำหนดว่าใครต้องเรียนหลักสูตรชุดไหน · ดึงรายชื่อจากงานบุคคลอัตโนมัติ</div>
            </div>
          </div>

          <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="d-flex align-items-center bg-light border rounded-3 px-2 py-1">
              <i class="bi bi-calendar3 text-muted me-2"></i>
              <select
                class="form-select form-select-sm border-0 bg-transparent fw-semibold text-dark py-1 pe-4"
                style="width: auto; box-shadow: none"
                v-model.number="selectedFiscalYear"
              >
                <option v-for="yr in fiscalYearOptions" :key="'afy-' + yr" :value="yr">ปีงบ {{ yr }}</option>
              </select>
            </div>
            <button
              type="button"
              class="btn btn-purple-gradient text-white rounded-3 px-3 py-2 fw-semibold d-flex align-items-center gap-2 shadow-sm"
              :disabled="savingAssign"
              @click="autoAssignCategories"
            >
              <i class="bi bi-stars"></i>
              <span>เติมหมวดอัตโนมัติ</span>
            </button>
          </div>
        </div>
      </div>

      <!-- 4 KPI Cards -->
      <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3">
              <div class="small text-muted mb-1">บุคลากรทั้งหมด</div>
              <div class="fs-3 fw-bold text-dark">{{ assignKpi.total }}</div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3">
              <div class="small text-muted mb-1">กำหนดหมวดแล้ว</div>
              <div class="fs-3 fw-bold text-success">{{ assignKpi.assigned }}</div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3">
              <div class="small text-muted mb-1">ยังไม่กำหนด</div>
              <div class="fs-3 fw-bold" style="color: #ea580c">{{ assignKpi.unassigned }}</div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3">
              <div class="small text-muted mb-1">เลือกไว้</div>
              <div class="fs-3 fw-bold text-purple">{{ selectedAssignIds.length }}</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Filter Bar -->
      <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="d-flex align-items-center border rounded-3 px-2 py-1 bg-white">
              <i class="bi bi-people text-purple me-2"></i>
              <select
                class="form-select form-select-sm border-0 bg-transparent fw-semibold text-dark py-1 pe-4"
                style="width: auto; box-shadow: none"
                v-model="assignFilterCategory"
              >
                <option value="">ทุกหมวด</option>
                <option value="__unassigned__">-- ยังไม่กำหนด --</option>
                <option v-for="cat in availableCategoryOptions" :key="'afc-' + cat" :value="cat">
                  {{ cat }}
                </option>
              </select>
            </div>

            <div class="d-flex align-items-center border rounded-3 px-2 py-1 bg-white">
              <i class="bi bi-building text-info me-2"></i>
              <select
                class="form-select form-select-sm border-0 bg-transparent fw-semibold text-dark py-1 pe-4"
                style="width: auto; box-shadow: none"
                v-model="assignFilterDeptId"
              >
                <option value="">ทุกกลุ่มงาน</option>
                <option v-for="d in departments" :key="'afd-' + d.HR_DEPARTMENT_SUB_ID" :value="String(d.HR_DEPARTMENT_SUB_ID)">
                  {{ d.HR_DEPARTMENT_SUB_NAME }}
                </option>
              </select>
            </div>

            <div v-if="selectedAssignIds.length > 0" class="d-flex flex-wrap align-items-center gap-2 ms-md-2">
              <select
                class="form-select form-select-sm rounded-3"
                style="width: auto"
                v-model="bulkCategoryTarget"
              >
                <option value="">-- เลือกหมวดที่จะเพิ่ม --</option>
                <option v-for="cat in availableCategoryOptions" :key="'blk-' + cat" :value="cat">
                  {{ cat }}
                </option>
              </select>
              <button
                type="button"
                class="btn btn-sm btn-indigo rounded-3 px-3 fw-semibold"
                :disabled="savingAssign || !bulkCategoryTarget"
                @click="bulkAssignSelected('add')"
              >
                + เพิ่มหมวดให้ {{ selectedAssignIds.length }} คน
              </button>
              <button
                type="button"
                class="btn btn-sm btn-outline-primary rounded-3 px-3 fw-semibold"
                :disabled="savingAssign || !bulkCategoryTarget"
                @click="bulkAssignSelected('replace')"
              >
                ตั้งเป็นหมวดเดียว
              </button>
            </div>
          </div>

          <div class="input-group input-group-sm" style="max-width: 260px">
            <span class="input-group-text bg-white border-end-0 text-muted">
              <i class="bi bi-search"></i>
            </span>
            <input
              type="text"
              class="form-control border-start-0 ps-0"
              v-model="assignSearchQuery"
              placeholder="ค้นหาชื่อ / ตำแหน่ง..."
            />
          </div>
        </div>
      </div>

      <!-- Staff Assignment Table -->
      <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr class="small text-muted">
                <th style="width: 44px" class="text-center">
                  <input
                    type="checkbox"
                    class="form-check-input"
                    :checked="isAllAssignSelected"
                    @change="toggleSelectAllAssign"
                  />
                </th>
                <th>ชื่อ-สกุล</th>
                <th>ตำแหน่ง</th>
                <th>กลุ่มงาน</th>
                <th class="text-center">ใบประกาศผ่าน</th>
                <th style="min-width: 300px">หมวดผู้เรียน (เลือกได้หลายหมวด)</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="filteredAssignStaff.length === 0">
                <td colspan="6" class="text-center py-4 text-muted">ไม่พบข้อมูลบุคลากรตามเงื่อนไขที่เลือก</td>
              </tr>
              <tr v-for="row in filteredAssignStaff" :key="'asg-' + row.person.ID">
                <td class="text-center">
                  <input
                    type="checkbox"
                    class="form-check-input"
                    :value="String(row.person.ID)"
                    v-model="selectedAssignIds"
                  />
                </td>
                <td class="fw-semibold text-dark">{{ row.person.FULLNAME }}</td>
                <td class="small text-muted">{{ row.person.HR_POSITION_NAME || '-' }}</td>
                <td class="small text-muted">{{ row.person.HR_DEPARTMENT_SUB_NAME || '-' }}</td>
                <td class="text-center small text-muted">
                  <span v-if="row.requiredCount > 0" class="badge bg-light text-dark border">
                    {{ row.passedCount }}/{{ row.requiredCount }}
                  </span>
                  <span v-else>-</span>
                </td>
                <td>
                  <div class="d-flex flex-wrap align-items-center gap-1">
                    <span
                      v-for="cat in row.assignedCategories"
                      :key="'asg-cat-' + row.person.ID + '-' + cat"
                      class="badge bg-purple-subtle text-purple border d-inline-flex align-items-center gap-1 py-1 px-2"
                    >
                      <span>{{ cat }}</span>
                      <button
                        type="button"
                        class="btn-close"
                        style="font-size: 0.55rem"
                        title="ลบหมวดนี้"
                        @click="removeStaffCategory(row.person.ID, cat)"
                      ></button>
                    </span>
                    <select
                      class="form-select form-select-sm rounded-3"
                      style="width: auto; min-width: 140px"
                      value=""
                      @change="addStaffCategory(row.person.ID, $event.target.value); $event.target.value = ''"
                    >
                      <option value="">
                        {{ row.assignedCategories.length === 0 ? '-- ยังไม่กำหนด --' : '+ เพิ่มหมวด' }}
                      </option>
                      <option
                        v-for="cat in availableCategoryOptions.filter((c) => !row.assignedCategories.includes(c))"
                        :key="'rc-' + row.person.ID + '-' + cat"
                        :value="cat"
                      >
                        + {{ cat }}
                      </option>
                    </select>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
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
              <select class="form-select" v-model="uploadForm.course_id" @change="uploadForm.slot_index = 0">
                <option value="" disabled>-- เลือกหลักสูตร --</option>
                <option v-for="c in courses" :key="'uc-' + c.id" :value="c.id">
                  {{ c.course_name }}
                </option>
              </select>
            </div>
            <div v-if="uploadCourseSubSlots.length > 1" class="mb-3">
              <label class="form-label small fw-bold">หัวข้อย่อย / ไฟล์ที่แนบ</label>
              <select class="form-select" v-model.number="uploadForm.slot_index">
                <option :value="0">อัปโหลดตามลำดับ (รองรับเลือกหลายไฟล์พร้อมกัน)</option>
                <option v-for="sub in uploadCourseSubSlots" :key="'uslot-' + sub.slotIndex" :value="sub.slotIndex">
                  {{ sub.slotIndex }}. {{ sub.title }}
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
              <label class="form-label small fw-bold">ไฟล์ใบประกาศ (รูปภาพ JPG/PNG หรือ PDF · เลือกได้หลายไฟล์พร้อมกัน)</label>
              <input
                ref="certFileInput"
                type="file"
                multiple
                class="form-control"
                accept="image/*,application/pdf"
                @change="uploadForm.files = Array.from($event.target.files || [])"
              />
              <div v-if="uploadForm.files.length > 0" class="form-text text-primary fw-semibold">
                เลือกแล้ว {{ uploadForm.files.length }} ไฟล์
              </div>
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

    <!-- Modal เพิ่ม / แก้ไขหลักสูตร -->
    <div
      v-if="showCourseModal"
      class="modal fade show d-block"
      tabindex="-1"
      style="background-color: rgba(0, 0, 0, 0.5); z-index: 1055"
    >
      <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header bg-white border-bottom px-4 py-3">
            <div class="d-flex align-items-center gap-3">
              <div class="modal-course-icon rounded-3 d-flex align-items-center justify-content-center text-indigo">
                <i class="bi bi-book fs-5"></i>
              </div>
              <div>
                <h5 class="modal-title fw-bold mb-0 text-dark">
                  {{ courseForm.id ? 'แก้ไขหลักสูตร' : 'เพิ่มหลักสูตร' }}
                </h5>
                <div class="small text-muted">ปีงบ {{ courseForm.fiscal_year }}</div>
              </div>
            </div>
            <button type="button" class="btn-close" @click="showCourseModal = false"></button>
          </div>
          <div class="modal-body p-4">
            <div class="mb-3">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label small fw-bold mb-0">หมวดผู้เรียน <span class="text-danger">*</span></label>
                <button
                  type="button"
                  class="btn btn-link btn-sm p-0 text-decoration-none"
                  @click="openCategoryModal"
                >
                  <i class="bi bi-tags me-1"></i>จัดการหมวดผู้เรียน
                </button>
              </div>
              <select
                class="form-select mb-2"
                :value="courseForm.categories[0] || ''"
                @change="setPrimaryCategory($event.target.value)"
              >
                <option v-for="cat in availableCategoryOptions" :key="'pri-cat-' + cat" :value="cat">
                  {{ cat }}
                </option>
              </select>
              <div class="border rounded-3 p-2 bg-light">
                <div class="small text-muted mb-1">เลือกเพิ่มเติมได้หลายหมวด (ถ้าหลักสูตรอยู่ในหลายหมวด):</div>
                <div class="d-flex flex-wrap gap-2">
                  <button
                    v-for="cat in availableCategoryOptions"
                    :key="'opt-cat-' + cat"
                    type="button"
                    class="btn btn-sm rounded-pill px-3"
                    :class="courseForm.categories.includes(cat) ? 'btn-indigo text-white shadow-sm' : 'btn-outline-secondary bg-white'"
                    @click="toggleCourseCategory(cat)"
                  >
                    <i class="bi me-1" :class="courseForm.categories.includes(cat) ? 'bi-check-circle-fill' : 'bi-plus-circle'"></i>
                    {{ cat }}
                  </button>
                </div>
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-bold">ชื่อหลักสูตร <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control"
                v-model="courseForm.course_name"
                placeholder="เช่น MOPH Digital Health Platform Concept"
              />
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-4">
                <label class="form-label small fw-bold">ประเภท</label>
                <select class="form-select" v-model="courseForm.course_type">
                  <option value="mandatory">บังคับ</option>
                  <option value="elective">เลือกเรียน</option>
                  <option value="optional">เพิ่มเติม</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-bold">จำนวนชั่วโมง</label>
                <input type="number" step="0.5" min="0" class="form-control" v-model.number="courseForm.hours" />
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-bold">จำนวนใบประกาศที่ต้องแนบ (ไฟล์)</label>
                <input
                  type="number"
                  min="1"
                  max="20"
                  class="form-control"
                  v-model.number="courseForm.required_files"
                  @input="syncRequiredFileNames(courseForm.required_files)"
                />
              </div>
            </div>

            <div v-if="Number(courseForm.required_files) > 1" class="border rounded-3 p-3 bg-light mb-3">
              <label class="form-label small fw-bold text-primary mb-2">
                <i class="bi bi-list-check me-1"></i>กำหนดชื่อหลักสูตรย่อย / ไฟล์ที่ต้องแนบ ({{ courseForm.required_files }} รายการ)
              </label>
              <div class="row g-2">
                <div
                  v-for="(_, fIdx) in courseForm.required_file_names"
                  :key="'rfn-' + fIdx"
                  class="col-md-6"
                >
                  <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white fw-semibold">{{ fIdx + 1 }}</span>
                    <input
                      type="text"
                      class="form-control"
                      v-model="courseForm.required_file_names[fIdx]"
                      :placeholder="'ชื่อหลักสูตรย่อย / ไฟล์ที่ ' + (fIdx + 1)"
                    />
                  </div>
                </div>
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-bold">ผู้จัดหลักสูตร</label>
              <input
                type="text"
                class="form-control"
                v-model="courseForm.provider"
                placeholder="เช่น MOPH Academy / TDGA / DGA e-Learning"
              />
            </div>

            <div class="mb-3">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label small fw-bold mb-0">ลิงก์เข้าเรียน (เพิ่มได้หลายลิงก์)</label>
                <button
                  type="button"
                  class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0"
                  @click="courseForm.course_links.push({ label: '', url: '' })"
                >
                  <i class="bi bi-plus-lg me-1"></i>เพิ่มลิงก์
                </button>
              </div>
              <div class="d-flex flex-column gap-2">
                <div
                  v-for="(lnk, lIdx) in courseForm.course_links"
                  :key="'cf-lnk-' + lIdx"
                  class="row g-2 align-items-center"
                >
                  <div class="col-md-4">
                    <input
                      type="text"
                      class="form-control form-control-sm"
                      v-model="lnk.label"
                      :placeholder="'ชื่อลิงก์ที่ ' + (lIdx + 1) + ' (เช่น Digital Skill)'"
                    />
                  </div>
                  <div class="col">
                    <input
                      type="url"
                      class="form-control form-control-sm"
                      v-model="lnk.url"
                      placeholder="https://academy.moph.go.th/course/..."
                    />
                  </div>
                  <div class="col-auto" v-if="courseForm.course_links.length > 1">
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-danger rounded-2 px-2 py-1"
                      @click="courseForm.course_links.splice(lIdx, 1)"
                      title="ลบลิงก์นี้"
                    >
                      <i class="bi bi-x"></i>
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-bold">รายละเอียด / เงื่อนไข</label>
              <input
                type="text"
                class="form-control"
                v-model="courseForm.description"
                placeholder="เช่น เลือกเรียน 1 หลักสูตร"
              />
            </div>

            <div class="mb-3">
              <label class="form-label small fw-bold">คำอธิบายเพิ่มเติม</label>
              <textarea
                rows="3"
                class="form-control"
                v-model="courseForm.course_note"
                placeholder="คำอธิบายรายละเอียดหลักสูตร วิธีเข้าเรียน หรือหมายเหตุเพิ่มเติม..."
              ></textarea>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-4">
                <label class="form-label small fw-bold">ลำดับแสดงผล</label>
                <input type="number" min="0" class="form-control" v-model.number="courseForm.sort_order" />
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-bold">สถานะ</label>
                <select class="form-select" v-model.number="courseForm.is_active">
                  <option :value="1">เปิดใช้งาน</option>
                  <option :value="0">ปิดใช้งาน</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-bold">อายุใบประกาศ (เดือน)</label>
                <select class="form-select" v-model.number="courseForm.validity_months">
                  <option :value="12">ทุก 1 ปี (12 เดือน)</option>
                  <option :value="24">ทุก 2 ปี (24 เดือน)</option>
                  <option :value="36">ทุก 3 ปี (36 เดือน)</option>
                  <option :value="60">ทุก 5 ปี (60 เดือน)</option>
                  <option :value="0">ตลอดชีพ (ไม่มีหมดอายุ)</option>
                </select>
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
                    style="max-width: 220px"
                    v-model="headSearchQuery"
                    placeholder="ค้นหาชื่อหัวหน้า..."
                  />
                  <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="form-check form-switch mb-0 me-1">
                      <input
                        class="form-check-input"
                        type="checkbox"
                        id="showAllForHeadsSwitch"
                        v-model="showAllStaffInHeads"
                      />
                      <label class="form-check-label small" for="showAllForHeadsSwitch">
                        แสดงรายชื่อทั้งหมด
                      </label>
                    </div>
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-primary"
                      @click="autoSelectHeadsByPosition"
                    >
                      <i class="bi bi-check2-all me-1"></i> เลือกหัวหน้าทั้งหมด
                    </button>
                    <span class="badge bg-primary">
                      เลือกแล้ว {{ courseForm.target_dept_ids.length }} คน
                    </span>
                  </div>
                </div>
                <div v-if="filteredHeadCandidates.length === 0" class="text-center py-3 text-muted small">
                  ไม่พบรายชื่อหัวหน้า (เปิด "แสดงรายชื่อทั้งหมด" เพื่อเลือกเพิ่มเติมได้)
                </div>
                <div v-else class="row g-2" style="max-height: 200px; overflow-y: auto">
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

    <!-- Modal จัดการหมวดหมู่ใบประกาศ -->
    <div
      v-if="showCategoryModal"
      class="modal fade show d-block"
      tabindex="-1"
      style="background-color: rgba(0, 0, 0, 0.55); z-index: 1060"
    >
      <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header bg-purple text-white border-0">
            <h5 class="modal-title fw-bold">
              <i class="bi bi-tags me-2"></i>จัดการหมวดหมู่ใบประกาศ
            </h5>
            <button type="button" class="btn-close btn-close-white" @click="showCategoryModal = false"></button>
          </div>
          <div class="modal-body p-4">
            <div class="input-group mb-3">
              <input
                type="text"
                class="form-control"
                v-model="newCategoryInput"
                placeholder="พิมพ์ชื่อหมวดหมู่ใหม่..."
                @keyup.enter="saveNewCategory"
              />
              <button
                type="button"
                class="btn btn-primary fw-semibold"
                :disabled="!newCategoryInput.trim() || savingCategory"
                @click="saveNewCategory"
              >
                <span v-if="savingCategory" class="spinner-border spinner-border-sm me-1"></span>
                <i v-else class="bi bi-plus-lg me-1"></i> เพิ่มหมวดหมู่
              </button>
            </div>

            <div class="list-group">
              <div
                v-for="cat in managedCategories"
                :key="'mcat-row-' + cat.id"
                class="list-group-item d-flex align-items-center justify-content-between gap-2"
              >
                <span class="fw-semibold text-dark">{{ cat.name }}</span>
                <button
                  type="button"
                  class="btn btn-sm btn-outline-danger"
                  @click="deleteManagedCategory(cat)"
                  title="ลบหมวดหมู่"
                >
                  <i class="bi bi-trash"></i>
                </button>
              </div>
              <div v-if="managedCategories.length === 0" class="text-center py-3 text-muted small">
                ยังไม่มีหมวดหมู่
              </div>
            </div>
          </div>
          <div class="modal-footer border-0">
            <button type="button" class="btn btn-secondary rounded-pill px-4" @click="showCategoryModal = false">
              ปิด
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
      leaderIds: [],
      departments: [],
      courses: [],
      managedCategories: [],
      certificates: [],
      staffCategories: [],
      savingAssign: false,
      assignFilterCategory: '',
      assignFilterDeptId: '',
      assignSearchQuery: '',
      selectedAssignIds: [],
      bulkCategoryTarget: '',
      showCategoryModal: false,
      savingCategory: false,
      filterCategory: '',
      myFilterCategory: '',
      filterDeptId: '',
      filterStatus: 'all',
      searchQuery: '',
      headSearchQuery: '',
      showAllStaffInHeads: false,
      showUploadModal: false,
      savingUpload: false,
      uploadForm: {
        person_id: '',
        course_id: '',
        slot_index: 0,
        sub_title: '',
        trained_date: new Date().toISOString().slice(0, 10),
        expire_date: '',
        files: [],
        note: ''
      },
      showCourseModal: false,
      coursesSubTab: 'courses',
      selectedFiscalYear: 2570,
      savingCourse: false,
      newCategoryInput: '',
      newCategoryColor: 'blue',
      categoryColorOptions: [
        { value: 'orange', label: 'ส้ม' },
        { value: 'purple', label: 'ม่วง' },
        { value: 'blue', label: 'น้ำเงิน' },
        { value: 'cyan', label: 'ฟ้า' },
        { value: 'emerald', label: 'เขียว' }
      ],
      presetCategories: [
        'ทั่วไป',
        'การช่วยชีวิต (CPR)',
        'การป้องกันการติดเชื้อ (IC)',
        'ความปลอดภัยทางไซเบอร์ / PDPA',
        'พัฒนาคุณภาพ (HA)',
        'บริหาร / ภาวะผู้นำ',
        'วิชาชีพเฉพาะทาง'
      ],
      courseForm: {
        id: 0,
        course_name: '',
        categories: ['ทั่วไป'],
        fiscal_year: 2570,
        course_type: 'mandatory',
        provider: '',
        course_url: '',
        course_links: [{ label: '', url: '' }],
        description: '',
        course_note: '',
        validity_months: 12,
        hours: 0,
        required_files: 1,
        required_file_names: [''],
        target_type: 'all',
        target_dept_ids: [],
        is_required: true,
        is_active: 1,
        sort_order: 0
      },
      previewCert: null,
      previewCertTitle: '',
      sidePreviewCert: null,
      sidePreviewTitle: '',
      sidePreviewCourse: null
    };
  },
  computed: {
    isAdmin() {
      const role = String(localStorage.getItem('user_role') || '').toLowerCase();
      return this.isSystemAdmin || role === 'admin' || role === 'administrator';
    },
    headStaffList() {
      const lidSet = new Set((this.leaderIds || []).map(String));
      return (this.allStaff || []).filter((s) => {
        if (lidSet.has(String(s.ID))) return true;
        const pos = String(s.HR_POSITION_NAME || '');
        return pos.includes('หัวหน้า') || pos.includes('ผู้อำนวยการ');
      });
    },
    filteredHeadCandidates() {
      const base = this.showAllStaffInHeads ? this.allStaff || [] : this.headStaffList;
      const q = this.headSearchQuery.trim().toLowerCase();
      if (!q) return base;
      return base.filter(
        (s) =>
          String(s.FULLNAME || '').toLowerCase().includes(q) ||
          String(s.HR_POSITION_NAME || '').toLowerCase().includes(q)
      );
    },
    courseCategories() {
      const set = new Set();
      for (const c of this.courses || []) {
        for (const cat of this.parseCategories(c.category)) {
          set.add(cat);
        }
      }
      return Array.from(set);
    },
    availableCategoryOptions() {
      const managedNames = (this.managedCategories || []).map((c) => String(c.name || '').trim()).filter(Boolean);
      const base = managedNames.length > 0 ? managedNames : this.presetCategories;
      const set = new Set([...base, ...this.courseCategories, ...(this.courseForm.categories || [])]);
      return Array.from(set);
    },
    fiscalYearOptions() {
      const years = new Set([2568, 2569, 2570, 2571]);
      for (const c of this.courses || []) {
        const y = Number(c.fiscal_year || 0);
        if (y > 2500) years.add(y);
      }
      return Array.from(years).sort((a, b) => b - a);
    },
    fiscalCourses() {
      return (this.courses || []).filter(
        (c) => Number(c.fiscal_year || 2570) === Number(this.selectedFiscalYear)
      );
    },
    staffCategoryMap() {
      const map = new Map();
      for (const sc of this.staffCategories || []) {
        if (Number(sc.fiscal_year || 2570) === Number(this.selectedFiscalYear)) {
          const cats = this.parseCategoriesRaw(sc.category_name);
          map.set(String(sc.person_id), cats);
        }
      }
      return map;
    },
    assignStaffRows() {
      return (this.allStaff || []).map((person) => {
        const pid = String(person.ID || '');
        const assignedCategories = this.staffCategoryMap.get(pid) || [];
        const reqCourses = this.fiscalCourses.filter((c) => this.isCourseRequiredForPerson(c, person));
        const passedCount = reqCourses.filter((c) => this.evaluateCertStatus(this.getLatestCert(pid, c.id)).isPassed).length;
        return {
          person,
          assignedCategories,
          requiredCount: reqCourses.length,
          passedCount
        };
      });
    },
    filteredAssignStaff() {
      const q = this.assignSearchQuery.trim().toLowerCase();
      return this.assignStaffRows.filter((row) => {
        if (this.assignFilterCategory === '__unassigned__' && row.assignedCategories.length > 0) return false;
        if (
          this.assignFilterCategory &&
          this.assignFilterCategory !== '__unassigned__' &&
          !row.assignedCategories.includes(this.assignFilterCategory)
        ) {
          return false;
        }
        if (
          this.assignFilterDeptId &&
          String(row.person.HR_DEPARTMENT_SUB_ID) !== String(this.assignFilterDeptId)
        ) {
          return false;
        }
        if (q) {
          const name = String(row.person.FULLNAME || '').toLowerCase();
          const pos = String(row.person.HR_POSITION_NAME || '').toLowerCase();
          if (!name.includes(q) && !pos.includes(q)) return false;
        }
        return true;
      });
    },
    assignKpi() {
      const total = this.assignStaffRows.length;
      const assigned = this.assignStaffRows.filter((r) => r.assignedCategories.length > 0).length;
      return { total, assigned, unassigned: total - assigned };
    },
    isAllAssignSelected() {
      if (this.filteredAssignStaff.length === 0) return false;
      const selSet = new Set(this.selectedAssignIds.map(String));
      return this.filteredAssignStaff.every((r) => selSet.has(String(r.person.ID)));
    },
    categoryCourseGroups() {
      const palette = ['orange', 'purple', 'blue', 'cyan', 'emerald'];
      const groups = [];
      const seen = new Set();

      (this.managedCategories || []).forEach((cat, idx) => {
        const name = String(cat.name || '').trim();
        if (!name || seen.has(name)) return;
        seen.add(name);
        const list = this.fiscalCourses.filter((c) => this.parseCategories(c.category).includes(name));
        groups.push({
          name,
          color: cat.color || palette[idx % palette.length],
          courses: list,
          requiredCount: list.filter((c) => (c.course_type || 'mandatory') === 'mandatory').length
        });
      });

      for (const c of this.fiscalCourses) {
        for (const catName of this.parseCategories(c.category)) {
          if (seen.has(catName)) continue;
          seen.add(catName);
          const list = this.fiscalCourses.filter((x) => this.parseCategories(x.category).includes(catName));
          groups.push({
            name: catName,
            color: palette[groups.length % palette.length],
            courses: list,
            requiredCount: list.filter((x) => (x.course_type || 'mandatory') === 'mandatory').length
          });
        }
      }

      return groups;
    },
    filteredMatrixCourses() {
      if (!this.filterCategory) return this.courses;
      return (this.courses || []).filter((c) =>
        this.parseCategories(c.category).includes(this.filterCategory)
      );
    },
    myAssignedCategories() {
      const pid = String(this.currentUser?.ID || '');
      return this.staffCategoryMap?.get(pid) || [];
    },
    myFilterCategoryOptions() {
      if (this.myAssignedCategories.length > 0) {
        return this.myAssignedCategories;
      }
      return this.courseCategories;
    },
    uploadCourseSubSlots() {
      const c = (this.courses || []).find((x) => Number(x.id) === Number(this.uploadForm.course_id));
      if (!c) return [];
      const req = Math.max(1, Number(c.required_files || 1));
      if (req <= 1) return [];
      const names = this.parseRequiredFileNames(c.required_file_names, req);
      return names.map((title, idx) => ({ slotIndex: idx + 1, title }));
    },
    myCourseRows() {
      const pid = String(this.currentUser?.ID || '');
      return this.courses
        .filter((c) => {
          if (this.myFilterCategory && !this.parseCategories(c.category).includes(this.myFilterCategory)) {
            return false;
          }
          return this.isCourseRequiredForPerson(c, this.currentUser);
        })
        .map((c) => {
          const certs = this.getCourseCerts(pid, c.id);
          const cert = certs[0] || null;
          const fileCerts = certs.filter((x) => Boolean(x.file_url));
          const requiredFiles = Math.max(1, Number(c.required_files || 1));
          const slotNames = this.parseRequiredFileNames(c.required_file_names, requiredFiles);
          const usedIds = new Set();
          const subSlots = slotNames.map((title, idx) => {
            const slotIdx = idx + 1;
            let matched = certs.find((x) => Number(x.slot_index) === slotIdx && !usedIds.has(x.id));
            if (!matched) {
              matched = certs.find((x) => Number(x.slot_index || 0) <= 0 && !usedIds.has(x.id));
            }
            if (matched) usedIds.add(matched.id);
            return {
              slotIndex: slotIdx,
              title,
              cert: matched || null,
              statusInfo: matched ? this.evaluateCertStatus(matched) : null
            };
          });
          const progress = this.evaluateCourseProgress(certs, requiredFiles);
          return {
            course: c,
            cert,
            certs,
            fileCerts,
            subSlots,
            requiredFiles,
            validCount: progress.validCount,
            statusInfo: progress.statusInfo
          };
        });
    },
    myGroupedByCategory() {
      const groupsMap = new Map();
      const assigned = this.myAssignedCategories;
      for (const row of this.myCourseRows) {
        const cats = this.parseCategories(row.course.category);
        const visibleCats = assigned.length > 0 ? cats.filter((c) => assigned.includes(c)) : cats;
        for (const cat of visibleCats) {
          if (this.myFilterCategory && cat !== this.myFilterCategory) continue;
          if (!groupsMap.has(cat)) groupsMap.set(cat, []);
          groupsMap.get(cat).push(row);
        }
      }
      return Array.from(groupsMap.entries()).map(([category, rows]) => ({
        category,
        rows,
        passedCount: rows.filter((r) => r.statusInfo.isPassed).length
      }));
    },
    mySummary() {
      const total = this.myCourseRows.length;
      const passed = this.myCourseRows.filter((r) => r.statusInfo.isPassed).length;
      return { total, passed };
    },
    activeSidePreview() {
      if (this.sidePreviewCert?.file_url) {
        return {
          cert: this.sidePreviewCert,
          title: this.sidePreviewTitle,
          course: this.sidePreviewCourse
        };
      }
      const firstWithFile = this.myCourseRows.find((r) => r.cert?.file_url);
      if (firstWithFile) {
        return {
          cert: firstWithFile.cert,
          title: firstWithFile.course.course_name,
          course: firstWithFile.course
        };
      }
      return null;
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
          const cells = this.filteredMatrixCourses.map((c) => {
            const required = this.isCourseRequiredForPerson(c, person);
            if (!required) return { course: c, required: false, cert: null, statusInfo: null };
            requiredCount++;
            const certs = this.getCourseCerts(pid, c.id);
            const cert = certs[0] || null;
            const requiredFiles = Math.max(1, Number(c.required_files || 1));
            const { statusInfo } = this.evaluateCourseProgress(certs, requiredFiles);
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
          this.managedCategories = trRes.data.categories || [];
          this.certificates = trRes.data.certificates || [];
          this.staffCategories = trRes.data.staff_categories || [];
          this.leaderIds = (trRes.data.leader_ids || []).map(String);
        }
      } finally {
        this.loading = false;
      }
    },
    parseCategoriesRaw(raw) {
      const str = String(raw || '').trim();
      if (!str) return [];
      return str
        .split(',')
        .map((s) => s.trim())
        .filter(Boolean);
    },
    isCourseRequiredForPerson(course, person) {
      if (!course) return false;
      const pid = String(person?.ID || '');
      const assignedCats = this.staffCategoryMap?.get(pid) || [];
      if (assignedCats.length > 0) {
        return this.parseCategories(course.category).some((c) => assignedCats.includes(c));
      }
      if (course.target_type === 'all') return true;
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
        const lidSet = new Set((this.leaderIds || []).map(String));
        if (lidSet.has(pid)) return true;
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
      this.courseForm.target_dept_ids = this.headStaffList.map((s) => String(s.ID));
    },
    toggleSelectAllAssign(event) {
      if (event.target.checked) {
        this.selectedAssignIds = this.filteredAssignStaff.map((r) => String(r.person.ID));
      } else {
        this.selectedAssignIds = [];
      }
    },
    async addStaffCategory(personId, categoryName) {
      if (!categoryName) return;
      const current = this.staffCategoryMap.get(String(personId)) || [];
      if (current.includes(categoryName)) return;
      await this.saveStaffCategories(personId, [...current, categoryName]);
    },
    async removeStaffCategory(personId, categoryName) {
      const current = this.staffCategoryMap.get(String(personId)) || [];
      await this.saveStaffCategories(
        personId,
        current.filter((c) => c !== categoryName)
      );
    },
    async saveStaffCategories(personId, categoriesList) {
      const categoryName = (categoriesList || []).filter(Boolean).join(', ');
      this.savingAssign = true;
      try {
        await axios.post(
          '/api-digital/training/api.php',
          {
            action: 'save_staff_category',
            person_id: String(personId),
            fiscal_year: this.selectedFiscalYear,
            category_name: categoryName
          },
          { headers: this.authHeaders() }
        );
        const idx = this.staffCategories.findIndex(
          (x) =>
            String(x.person_id) === String(personId) &&
            Number(x.fiscal_year || 2570) === Number(this.selectedFiscalYear)
        );
        if (categoryName === '') {
          if (idx >= 0) this.staffCategories.splice(idx, 1);
        } else if (idx >= 0) {
          this.staffCategories[idx].category_name = categoryName;
        } else {
          this.staffCategories.push({
            person_id: String(personId),
            fiscal_year: this.selectedFiscalYear,
            category_name: categoryName
          });
        }
      } finally {
        this.savingAssign = false;
      }
    },
    async bulkAssignSelected(mode = 'add') {
      if (!this.bulkCategoryTarget || this.selectedAssignIds.length === 0) return;
      this.savingAssign = true;
      try {
        const items = this.selectedAssignIds.map((pid) => {
          const existing = this.staffCategoryMap.get(String(pid)) || [];
          const nextCats =
            mode === 'replace'
              ? [this.bulkCategoryTarget]
              : Array.from(new Set([...existing, this.bulkCategoryTarget]));
          return {
            person_id: String(pid),
            category_name: nextCats.join(', ')
          };
        });
        const res = await axios.post(
          '/api-digital/training/api.php',
          {
            action: 'bulk_save_staff_categories',
            fiscal_year: this.selectedFiscalYear,
            items
          },
          { headers: this.authHeaders() }
        );
        if (res.data?.status === 'success') {
          this.selectedAssignIds = [];
          this.bulkCategoryTarget = '';
          await this.loadAllData();
          Swal.fire({ icon: 'success', title: 'กำหนดหมวดเรียบร้อย', timer: 1200, showConfirmButton: false });
        }
      } finally {
        this.savingAssign = false;
      }
    },
    async autoAssignCategories() {
      const cats = this.availableCategoryOptions;
      if (cats.length === 0) return;
      const findCat = (keywords, fallback) =>
        cats.find((c) => keywords.some((k) => c.toLowerCase().includes(k.toLowerCase()))) || fallback;

      const directorCat = findCat(['ผู้อำนวยการโรงพยาบาล', 'ผู้บริหารสูงสุด'], cats[0]);
      const deputyCat = findCat(['รองผู้อำนวยการ', 'ผู้ช่วยผู้อำนวยการ'], directorCat);
      const headCat = findCat(['หัวหน้ากลุ่มงาน', 'หัวหน้า'], deputyCat);
      const itCat = findCat(['it', 'ดิจิทัล', 'สารสนเทศ'], cats[cats.length - 1]);
      const generalCat = findCat(['บุคลากรทั่วไป', 'เจ้าหน้าที่ทั่วไป', 'ทั่วไป'], cats[cats.length - 1]);

      const lidSet = new Set((this.leaderIds || []).map(String));
      const items = (this.allStaff || []).map((s) => {
        const pos = String(s.HR_POSITION_NAME || '');
        const dept = String(s.HR_DEPARTMENT_SUB_NAME || '');
        const matched = [];

        if (pos.includes('รองผู้อำนวยการ') || pos.includes('ผู้ช่วยผู้อำนวยการ')) {
          matched.push(deputyCat);
        } else if (pos.includes('ผู้อำนวยการ')) {
          matched.push(directorCat);
        } else if (lidSet.has(String(s.ID)) || pos.includes('หัวหน้า')) {
          matched.push(headCat);
        }

        if (
          pos.toLowerCase().includes('it') ||
          pos.includes('สารสนเทศ') ||
          pos.includes('คอมพิวเตอร์') ||
          dept.includes('ดิจิทัล') ||
          dept.includes('สารสนเทศ')
        ) {
          matched.push(itCat);
        }

        if (matched.length === 0) {
          matched.push(generalCat);
        }

        return {
          person_id: String(s.ID),
          category_name: Array.from(new Set(matched)).join(', ')
        };
      });

      const conf = await Swal.fire({
        title: `เติมหมวดอัตโนมัติให้บุคลากร ${items.length} คน?`,
        text: `ระบบจะจัดหมวดตามตำแหน่งและกลุ่มงานให้อัตโนมัติสำหรับปีงบ ${this.selectedFiscalYear}`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'ยืนยันเติมหมวด',
        cancelButtonText: 'ยกเลิก'
      });
      if (!conf.isConfirmed) return;

      this.savingAssign = true;
      try {
        const res = await axios.post(
          '/api-digital/training/api.php',
          {
            action: 'bulk_save_staff_categories',
            fiscal_year: this.selectedFiscalYear,
            items
          },
          { headers: this.authHeaders() }
        );
        if (res.data?.status === 'success') {
          await this.loadAllData();
          Swal.fire({ icon: 'success', title: 'เติมหมวดอัตโนมัติเรียบร้อย', timer: 1400, showConfirmButton: false });
        }
      } finally {
        this.savingAssign = false;
      }
    },
    getCourseCerts(personId, courseId) {
      return (this.certificates || []).filter(
        (c) => String(c.person_id) === String(personId) && Number(c.course_id) === Number(courseId)
      );
    },
    getLatestCert(personId, courseId) {
      return this.getCourseCerts(personId, courseId)[0] || null;
    },
    evaluateCourseProgress(certs, requiredFiles = 1) {
      const req = Math.max(1, Number(requiredFiles || 1));
      const list = Array.isArray(certs) ? certs : [];
      if (req <= 1) {
        const statusInfo = this.evaluateCertStatus(list[0] || null);
        return { validCount: statusInfo.isPassed ? 1 : 0, statusInfo };
      }
      const evaluated = list.map((c) => this.evaluateCertStatus(c));
      const validList = evaluated.filter((s) => s.isPassed);
      const validCount = validList.length;
      if (validCount >= req) {
        const hasExpiring = validList.some((s) => s.key === 'expiring');
        return {
          validCount,
          statusInfo: hasExpiring
            ? {
                key: 'expiring',
                isPassed: true,
                label: `ใกล้หมดอายุ (${validCount}/${req})`,
                shortLabel: `⚠ ${validCount}/${req}`,
                badgeCls: 'bg-warning text-dark',
                btnCls: 'btn-warning text-dark'
              }
            : {
                key: 'valid',
                isPassed: true,
                label: `ผ่านแล้ว (${validCount}/${req})`,
                shortLabel: `✓ ${validCount}/${req}`,
                badgeCls: 'bg-success text-white',
                btnCls: 'btn-success'
              }
        };
      }
      if (validCount > 0) {
        return {
          validCount,
          statusInfo: {
            key: 'partial',
            isPassed: false,
            label: `ส่งแล้ว ${validCount}/${req} ไฟล์`,
            shortLabel: `${validCount}/${req}`,
            badgeCls: 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            btnCls: 'btn-outline-warning text-dark'
          }
        };
      }
      if (list.length > 0) {
        return {
          validCount: 0,
          statusInfo: {
            key: 'expired',
            isPassed: false,
            label: `หมดอายุแล้ว (0/${req})`,
            shortLabel: `✕ 0/${req}`,
            badgeCls: 'bg-danger text-white',
            btnCls: 'btn-danger'
          }
        };
      }
      return {
        validCount: 0,
        statusInfo: {
          key: 'missing',
          isPassed: false,
          label: `ยังไม่อบรม (0/${req})`,
          shortLabel: `✕ 0/${req}`,
          badgeCls: 'bg-danger-subtle text-danger border border-danger-subtle',
          btnCls: 'btn-outline-danger'
        }
      };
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
    openUploadModal(person = null, courseId = '', slotIndex = 0, subTitle = '') {
      const target = person || this.currentUser;
      this.uploadForm = {
        person_id: target?.ID ? String(target.ID) : String(localStorage.getItem('user_id') || ''),
        course_id: courseId || (this.courses[0]?.id || ''),
        slot_index: Number(slotIndex || 0),
        sub_title: subTitle || '',
        trained_date: new Date().toISOString().slice(0, 10),
        expire_date: '',
        files: [],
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
        fd.append('slot_index', String(this.uploadForm.slot_index || 0));
        const slotMatch = this.uploadCourseSubSlots.find((s) => s.slotIndex === Number(this.uploadForm.slot_index));
        fd.append('sub_title', slotMatch ? slotMatch.title : (this.uploadForm.sub_title || ''));
        fd.append('trained_date', this.uploadForm.trained_date);
        fd.append('expire_date', this.uploadForm.expire_date || '');
        fd.append('note', this.uploadForm.note || '');
        for (const f of this.uploadForm.files || []) {
          fd.append('files[]', f);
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
    parseCategories(raw) {
      if (Array.isArray(raw)) {
        const cleaned = raw.map((x) => String(x || '').trim()).filter(Boolean);
        return cleaned.length > 0 ? cleaned : ['ทั่วไป'];
      }
      const str = String(raw || '').trim();
      if (!str) return ['ทั่วไป'];
      if (str.startsWith('[')) {
        try {
          const parsed = JSON.parse(str);
          if (Array.isArray(parsed)) {
            const cleaned = parsed.map((x) => String(x || '').trim()).filter(Boolean);
            return cleaned.length > 0 ? cleaned : ['ทั่วไป'];
          }
        } catch {
          // fallback to comma-split
        }
      }
      const parts = str
        .split(',')
        .map((s) => s.trim())
        .filter(Boolean);
      return parts.length > 0 ? parts : ['ทั่วไป'];
    },
    openCategoryModal() {
      this.newCategoryInput = '';
      this.showCategoryModal = true;
    },
    getCategoryIcon(color) {
      const map = {
        orange: 'bi-award',
        purple: 'bi-shield-check',
        blue: 'bi-person-badge',
        cyan: 'bi-laptop',
        emerald: 'bi-people'
      };
      return map[color] || 'bi-bookmark-star';
    },
    getCategoryColor(catName) {
      const found = (this.managedCategories || []).find((c) => String(c.name || '').trim() === String(catName || '').trim());
      if (found?.color) return found.color;
      const palette = ['purple', 'blue', 'cyan', 'emerald', 'orange'];
      const idx = (this.managedCategories || []).findIndex((c) => String(c.name || '').trim() === String(catName || '').trim());
      return idx >= 0 ? palette[idx % palette.length] : 'purple';
    },
    getCourseTypeLabel(type) {
      if (type === 'elective') return 'เลือกเรียน';
      if (type === 'optional') return 'เพิ่มเติม';
      return 'บังคับ';
    },
    getCourseTypeBadgeClass(type) {
      if (type === 'elective') return 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
      if (type === 'optional') return 'bg-secondary-subtle text-secondary border';
      return 'bg-danger-subtle text-danger border border-danger-subtle';
    },
    setPrimaryCategory(cat) {
      if (!cat) return;
      const rest = (this.courseForm.categories || []).filter((c) => c !== cat);
      this.courseForm.categories = [cat, ...rest];
    },
    async saveNewCategory() {
      const name = this.newCategoryInput.trim();
      if (!name) return;
      this.savingCategory = true;
      try {
        const res = await axios.post(
          '/api-digital/training/api.php',
          { action: 'save_category', name, color: this.newCategoryColor || 'blue' },
          { headers: this.authHeaders() }
        );
        if (res.data?.status === 'success') {
          this.newCategoryInput = '';
          await this.loadAllData();
        }
      } finally {
        this.savingCategory = false;
      }
    },
    async updateCategoryColor(cat, color) {
      await axios.post(
        '/api-digital/training/api.php',
        { action: 'save_category', id: cat.id, name: cat.name, color },
        { headers: this.authHeaders() }
      );
      await this.loadAllData();
    },
    async copyFiscalYear() {
      const targets = this.fiscalYearOptions.filter((y) => Number(y) !== Number(this.selectedFiscalYear));
      const inputOptions = {};
      for (const y of targets) {
        inputOptions[y] = `ปีงบ ${y}`;
      }
      const { value: toYear } = await Swal.fire({
        title: `คัดลอกหลักสูตรจากปีงบ ${this.selectedFiscalYear}`,
        input: 'select',
        inputOptions,
        inputPlaceholder: 'เลือกปีงบประมาณปลายทาง',
        showCancelButton: true,
        confirmButtonText: 'คัดลอก',
        cancelButtonText: 'ยกเลิก'
      });
      if (!toYear) return;
      const res = await axios.post(
        '/api-digital/training/api.php',
        { action: 'copy_fiscal_year', from_year: this.selectedFiscalYear, to_year: Number(toYear) },
        { headers: this.authHeaders() }
      );
      if (res.data?.status === 'success') {
        this.selectedFiscalYear = Number(toYear);
        await this.loadAllData();
        Swal.fire({ icon: 'success', title: res.data?.message || 'คัดลอกเรียบร้อย', timer: 1400, showConfirmButton: false });
      } else {
        Swal.fire('ไม่สำเร็จ', res.data?.message || 'คัดลอกไม่สำเร็จ', 'error');
      }
    },
    async deleteManagedCategory(cat) {
      const conf = await Swal.fire({
        title: `ลบหมวดหมู่ "${cat.name}"?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'ลบ',
        cancelButtonText: 'ยกเลิก'
      });
      if (!conf.isConfirmed) return;
      await axios.post(
        '/api-digital/training/api.php',
        { action: 'delete_category', id: cat.id },
        { headers: this.authHeaders() }
      );
      await this.loadAllData();
    },
    toggleCourseCategory(cat) {
      const idx = this.courseForm.categories.indexOf(cat);
      if (idx >= 0) {
        if (this.courseForm.categories.length > 1) {
          this.courseForm.categories.splice(idx, 1);
        }
      } else {
        this.courseForm.categories.push(cat);
      }
    },
    addCustomCourseCategory() {
      const val = this.newCategoryInput.trim();
      if (!val) return;
      if (!this.courseForm.categories.includes(val)) {
        this.courseForm.categories.push(val);
      }
      this.newCategoryInput = '';
    },
    parseCourseLinks(raw) {
      const str = String(raw || '').trim();
      if (!str) return [];
      if (str.startsWith('[')) {
        try {
          const parsed = JSON.parse(str);
          if (Array.isArray(parsed)) {
            return parsed
              .map((x) => ({
                label: String(x?.label || '').trim(),
                url: String(x?.url || '').trim()
              }))
              .filter((x) => x.url !== '');
          }
        } catch {
          // fallback below
        }
      }
      return [{ label: '', url: str }];
    },
    parseRequiredFileNames(raw, count) {
      const n = Math.max(1, Number(count || 1));
      let arr = [];
      if (Array.isArray(raw)) {
        arr = raw.map((x) => String(x || '').trim());
      } else if (typeof raw === 'string' && raw.trim().startsWith('[')) {
        try {
          const parsed = JSON.parse(raw);
          if (Array.isArray(parsed)) arr = parsed.map((x) => String(x || '').trim());
        } catch {
          arr = [];
        }
      }
      const out = [];
      for (let i = 0; i < n; i++) {
        out.push(arr[i] || `หลักสูตรย่อยที่ ${i + 1}`);
      }
      return out;
    },
    syncRequiredFileNames(count) {
      const n = Math.max(1, Math.min(20, Number(count || 1)));
      const cur = Array.isArray(this.courseForm.required_file_names) ? [...this.courseForm.required_file_names] : [];
      const next = [];
      for (let i = 0; i < n; i++) {
        next.push(cur[i] !== undefined ? cur[i] : '');
      }
      this.courseForm.required_file_names = next;
    },
    openCourseModal(course = null, defaultCategory = '') {
      this.newCategoryInput = '';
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
          categories: this.parseCategories(course.category),
          fiscal_year: Number(course.fiscal_year || this.selectedFiscalYear || 2570),
          course_type: course.course_type || 'mandatory',
          provider: course.provider || '',
          course_url: course.course_url || '',
          course_links: (() => {
            const links = this.parseCourseLinks(course.course_url);
            return links.length > 0 ? links : [{ label: '', url: '' }];
          })(),
          description: course.description || '',
          course_note: course.course_note || '',
          validity_months: Number(course.validity_months || 0),
          hours: Number(course.hours || 0),
          required_files: Math.max(1, Number(course.required_files || 1)),
          required_file_names: this.parseRequiredFileNames(
            course.required_file_names,
            Math.max(1, Number(course.required_files || 1))
          ).map((name, i) => (name === `หลักสูตรย่อยที่ ${i + 1}` && !course.required_file_names ? '' : name)),
          target_type: course.target_type || 'all',
          target_dept_ids: deptIds,
          is_required: Boolean(Number(course.is_required ?? 1)),
          is_active: Number(course.is_active ?? 1),
          sort_order: Number(course.sort_order || 0)
        };
      } else {
        const firstCat = defaultCategory || this.availableCategoryOptions[0] || 'ทั่วไป';
        this.courseForm = {
          id: 0,
          course_name: '',
          categories: [firstCat],
          fiscal_year: Number(this.selectedFiscalYear || 2570),
          course_type: 'mandatory',
          provider: '',
          course_url: '',
          course_links: [{ label: '', url: '' }],
          description: '',
          course_note: '',
          validity_months: 12,
          hours: 0,
          required_files: 1,
          required_file_names: [''],
          target_type: 'all',
          target_dept_ids: [],
          is_required: true,
          is_active: 1,
          sort_order: 0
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
        const categoryStr = (
          this.courseForm.categories.length > 0 ? this.courseForm.categories : ['ทั่วไป']
        ).join(', ');
        const cleanedLinks = (this.courseForm.course_links || [])
          .map((l) => ({
            label: String(l?.label || '').trim(),
            url: String(l?.url || '').trim()
          }))
          .filter((l) => l.url !== '');
        const serializedCourseUrl =
          cleanedLinks.length === 0
            ? ''
            : cleanedLinks.length === 1 && !cleanedLinks[0].label
            ? cleanedLinks[0].url
            : JSON.stringify(cleanedLinks);

        const payload = {
          action: 'save_course',
          ...this.courseForm,
          course_url: serializedCourseUrl,
          category: categoryStr,
          is_required: this.courseForm.course_type === 'mandatory' ? 1 : 0
        };
        const res = await axios.post(
          '/api-digital/training/api.php',
          payload,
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
    selectSidePreview(cert, courseTitle, course = null) {
      this.sidePreviewCert = cert;
      this.sidePreviewTitle = courseTitle;
      this.sidePreviewCourse = course;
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

.btn-purple {
  background-color: #6f42c1 !important;
  border-color: #6f42c1 !important;
  color: #ffffff !important;
}

.btn-purple:hover {
  background-color: #5b34a6 !important;
  border-color: #5b34a6 !important;
  color: #ffffff !important;
}

.sticky-name-col {
  position: sticky;
  left: 0;
  z-index: 3;
  min-width: 220px;
  box-shadow: 2px 0 6px rgba(15, 23, 42, 0.05);
}

.settings-icon-box {
  width: 44px;
  height: 44px;
  background: linear-gradient(135deg, #1e293b, #334155);
}

.my-avatar-box {
  width: 48px;
  height: 48px;
  background: linear-gradient(135deg, #7c3aed, #4f46e5);
}

.my-course-card {
  transition: transform 0.15s ease, box-shadow 0.15s ease;
  border-left: 4px solid #cbd5e1 !important;
}

.my-course-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 0.5rem 1rem rgba(15, 23, 42, 0.08) !important;
}

.status-stripe--passed {
  border-left-color: #10b981 !important;
}

.status-stripe--partial {
  border-left-color: #f59e0b !important;
}

.status-stripe--missing {
  border-left-color: #ef4444 !important;
}

.assign-icon-box {
  width: 44px;
  height: 44px;
  background: linear-gradient(135deg, #7c3aed, #6d28d9);
}

.btn-purple-gradient {
  background: linear-gradient(90deg, #8b5cf6, #7c3aed) !important;
  border: none !important;
  color: #ffffff !important;
}

.btn-purple-gradient:hover {
  background: linear-gradient(90deg, #7c3aed, #6d28d9) !important;
  color: #ffffff !important;
}

.modal-course-icon {
  width: 40px;
  height: 40px;
  background-color: #eef2ff;
  color: #4f46e5;
}

.text-indigo {
  color: #4f46e5 !important;
}

.btn-indigo {
  background-color: #4f46e5 !important;
  border-color: #4f46e5 !important;
  color: #ffffff !important;
}

.btn-indigo:hover {
  background-color: #4338ca !important;
  border-color: #4338ca !important;
  color: #ffffff !important;
}

.btn-white {
  background-color: #ffffff;
}

.cat-banner--orange {
  background: linear-gradient(90deg, #f59e0b, #ea580c);
}

.cat-banner--purple {
  background: linear-gradient(90deg, #a855f7, #7c3aed);
}

.cat-banner--blue {
  background: linear-gradient(90deg, #3b82f6, #4f46e5);
}

.cat-banner--cyan {
  background: linear-gradient(90deg, #06b6d4, #0284c7);
}

.cat-banner--emerald {
  background: linear-gradient(90deg, #10b981, #059669);
}

.cat-banner-icon {
  width: 38px;
  height: 38px;
  background: rgba(255, 255, 255, 0.22);
  font-size: 1.1rem;
}

.cat-banner-btn {
  background: rgba(255, 255, 255, 0.2);
  color: #ffffff;
  border: 1px solid rgba(255, 255, 255, 0.35);
}

.cat-banner-btn:hover {
  background: rgba(255, 255, 255, 0.32);
  color: #ffffff;
}

.color-dot-btn,
.color-dot-preview {
  width: 22px;
  height: 22px;
  display: inline-block;
}

.color-dot-btn.is-selected {
  outline: 2px solid #1e293b;
  outline-offset: 2px;
}

.color-dot--orange {
  background-color: #f97316;
}

.color-dot--purple {
  background-color: #8b5cf6;
}

.color-dot--blue {
  background-color: #3b82f6;
}

.color-dot--cyan {
  background-color: #06b6d4;
}

.color-dot--emerald {
  background-color: #10b981;
}
</style>

