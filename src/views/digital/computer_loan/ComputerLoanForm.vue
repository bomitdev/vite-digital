<template>
  <div class="loan-page min-vh-100 py-4 px-3">
    <div class="container-xl mx-auto" style="max-width: 1180px">
      <!-- Top Header -->
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
          <div class="hero-icon-wrap shadow-sm">
            <i class="bi bi-pc-display-horizontal"></i>
          </div>
          <div>
            <h4 class="fw-bold text-dark mb-0">แบบฟอร์มขอยืมอุปกรณ์คอมพิวเตอร์</h4>
            <small class="text-muted">
              เลือกอุปกรณ์สำรองที่ต้องการ ระบุวัตถุประสงค์ และติดตามสถานะคำขอยืมได้ในหน้าเดียว
            </small>
          </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <span class="badge-purple-soft rounded-pill px-3 py-2 fw-semibold small">
            <i class="bi bi-laptop me-1"></i>
            พร้อมยืม {{ availableAssets.length }} รายการ
          </span>
          <button
            type="button"
            class="btn btn-white btn-sm rounded-pill px-3 py-2 shadow-sm border text-secondary fw-semibold d-inline-flex align-items-center gap-1"
            @click="$router.back()"
          >
            <i class="bi bi-arrow-left"></i>
            <span>ย้อนกลับ</span>
          </button>
        </div>
      </div>

      <!-- Mode Switch Tabs -->
      <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
        <button
          type="button"
          class="mode-pill"
          :class="{ active: activeTab === 'form' }"
          @click="activeTab = 'form'"
        >
          <i class="bi bi-plus-circle-fill me-1"></i> ยื่นคำขอยืมอุปกรณ์
        </button>
        <button
          type="button"
          class="mode-pill"
          :class="{ active: activeTab === 'history' }"
          @click="switchToHistory"
        >
          <i class="bi bi-clock-history me-1"></i> ประวัติการขอยืมของฉัน
          <span v-if="myLoans.length > 0" class="tab-count-badge ms-1">{{ myLoans.length }}</span>
        </button>
      </div>

      <!-- ================= TAB 1: LOAN FORM ================= -->
      <div v-show="activeTab === 'form'" class="row g-4 align-items-start">
        <!-- Left: Main 3-Step Form -->
        <div class="col-lg-8">
          <div class="card main-form-card border-0 rounded-4 overflow-hidden">
            <div class="card-top-accent"></div>
            <div class="card-body p-3 p-md-4">
              <form @submit.prevent="openConfirmModal" novalidate>
                <!-- Step 1: Borrower Info -->
                <div class="form-section mb-4">
                  <div class="section-title mb-3">
                    <span class="step-badge">1</span>
                    <div>
                      <h6 class="fw-bold text-dark mb-0">ข้อมูลผู้ขอยืม</h6>
                      <small class="text-muted">ดึงข้อมูลจากระบบบุคลากรอัตโนมัติ (แก้ไขได้หากยืมแทน)</small>
                    </div>
                  </div>

                  <div class="row g-3">
                    <div class="col-md-6">
                      <label class="form-label small fw-semibold text-dark mb-1">
                        ชื่อผู้ยืม <span class="text-danger">*</span>
                      </label>
                      <div class="input-group input-group-modern">
                        <span class="input-group-text">
                          <i class="bi bi-person-fill"></i>
                        </span>
                        <input
                          type="text"
                          v-model="form.borrower_name"
                          list="staffList"
                          class="form-control"
                          required
                          placeholder="พิมพ์หรือเลือกชื่อ-นามสกุล"
                          @change="onStaffSelected"
                        />
                      </div>
                      <datalist id="staffList">
                        <option
                          v-for="staff in staffList"
                          :key="staff.ID"
                          :value="staff.FULLNAME"
                        ></option>
                      </datalist>
                    </div>

                    <div class="col-md-6">
                      <label class="form-label small fw-semibold text-dark mb-1">
                        เบอร์โทรศัพท์ติดต่อ <span class="text-muted fw-normal">(เพื่อประสานงาน)</span>
                      </label>
                      <div class="input-group input-group-modern">
                        <span class="input-group-text">
                          <i class="bi bi-telephone-fill"></i>
                        </span>
                        <input
                          type="tel"
                          v-model="form.phone"
                          class="form-control"
                          placeholder="เช่น 08x-xxx-xxxx หรือเบอร์ภายใน"
                        />
                      </div>
                    </div>

                    <div class="col-12">
                      <label class="form-label small fw-semibold text-dark mb-1">
                        หน่วยงาน / แผนก <span class="text-danger">*</span>
                      </label>
                      <div class="input-group input-group-modern">
                        <span class="input-group-text">
                          <i class="bi bi-building-fill"></i>
                        </span>
                        <input
                          type="text"
                          v-model="form.department"
                          list="deptList"
                          class="form-control"
                          required
                          placeholder="ระบุหน่วยงาน/แผนก"
                        />
                      </div>
                      <datalist id="deptList">
                        <option
                          v-for="dept in departmentList"
                          :key="dept.HR_DEPARTMENT_SUB_ID"
                          :value="dept.HR_DEPARTMENT_SUB_NAME"
                        ></option>
                      </datalist>
                    </div>
                  </div>
                </div>

                <!-- Step 2: Asset Card Grid Selection -->
                <div class="form-section mb-4 pt-3 border-top">
                  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="section-title">
                      <span class="step-badge">2</span>
                      <div>
                        <h6 class="fw-bold text-dark mb-0">
                          เลือกอุปกรณ์ที่ต้องการยืม <span class="text-danger">*</span>
                        </h6>
                        <small class="text-muted">แสดงเฉพาะเครื่องสำรองที่พร้อมให้ยืมตอนนี้</small>
                      </div>
                    </div>
                    <div v-if="availableAssets.length > 3" class="search-asset-wrap">
                      <i class="bi bi-search text-purple"></i>
                      <input
                        type="text"
                        v-model="assetSearch"
                        class="form-control form-control-sm border-0 bg-transparent shadow-none"
                        placeholder="ค้นหารหัส, รุ่น, ยี่ห้อ..."
                      />
                    </div>
                  </div>

                  <div v-if="loadingAssets" class="text-center py-4 text-muted small">
                    <div class="spinner-border spinner-border-sm text-purple me-2"></div>
                    กำลังโหลดรายการอุปกรณ์พร้อมยืม...
                  </div>

                  <div
                    v-else-if="filteredAssets.length === 0"
                    class="empty-assets-box text-center py-4 px-3 rounded-4"
                  >
                    <i class="bi bi-inbox fs-2 text-muted opacity-50 d-block mb-1"></i>
                    <div class="fw-semibold text-dark small mb-1">
                      {{ assetSearch ? 'ไม่พบอุปกรณ์ที่ตรงกับคำค้นหา' : 'ขณะนี้ยังไม่มีอุปกรณ์สำรองที่ว่างให้ยืม' }}
                    </div>
                    <small class="text-muted">
                      {{ assetSearch ? 'ลองล้างคำค้นหาเพื่อดูรายการทั้งหมด' : 'กรุณาติดต่อกลุ่มงานสุขภาพดิจิทัลหากมีความจำเป็นเร่งด่วน' }}
                    </small>
                  </div>

                  <div v-else class="row g-3">
                    <div
                      v-for="asset in filteredAssets"
                      :key="asset.id"
                      class="col-12 col-sm-6"
                    >
                      <button
                        type="button"
                        class="asset-pick-card w-100 h-100 text-start"
                        :class="{ 'is-selected': String(form.asset_id) === String(asset.id) }"
                        @click="form.asset_id = asset.id"
                      >
                        <div class="asset-selected-check" v-if="String(form.asset_id) === String(asset.id)">
                          <i class="bi bi-check-lg"></i>
                        </div>

                        <div class="d-flex align-items-start gap-3 mb-2 w-100" style="min-width: 0;">
                          <img
                            v-if="asset.image_path && !failedImages[asset.id]"
                            :src="getImageUrl(asset.image_path)"
                            class="asset-thumb border"
                            alt=""
                            @error="onAssetImgError(asset.id)"
                          />
                          <div v-else class="asset-thumb-placeholder">
                            <i class="bi bi-pc-display"></i>
                          </div>
                          <div class="flex-grow-1 overflow-hidden" style="min-width: 0; padding-right: 22px;">
                            <span class="asset-code-chip d-inline-block mb-1 text-truncate" style="max-width: 100%;">{{ asset.asset_code }}</span>
                            <div class="fw-bold text-dark small asset-title-clamp" :title="asset.name">
                              {{ asset.name }}
                            </div>
                          </div>
                        </div>

                        <div class="small text-muted text-truncate w-100 mb-2">
                          {{ asset.type || 'อุปกรณ์คอมฯ' }}
                          <span v-if="asset.brand"> · {{ asset.brand }}</span>
                          <span v-if="asset.model"> {{ asset.model }}</span>
                        </div>

                        <div class="d-flex flex-wrap gap-1 mt-auto">
                          <span v-if="asset.spec_cpu" class="spec-chip">
                            <i class="bi bi-cpu me-1"></i>{{ asset.spec_cpu }}
                          </span>
                          <span v-if="asset.spec_ram" class="spec-chip">
                            <i class="bi bi-memory me-1"></i>RAM {{ asset.spec_ram }}
                          </span>
                          <span v-if="asset.spec_storage" class="spec-chip">
                            <i class="bi bi-hdd me-1"></i>{{ asset.spec_storage }}
                          </span>
                        </div>
                      </button>
                    </div>
                  </div>
                </div>

                <!-- Step 3: Objective & Return Date -->
                <div class="form-section mb-4 pt-3 border-top">
                  <div class="section-title mb-3">
                    <span class="step-badge">3</span>
                    <div>
                      <h6 class="fw-bold text-dark mb-0">รายละเอียดการใช้งานและกำหนดส่งคืน</h6>
                      <small class="text-muted">ระบุเหตุผลการยืมและเลือกวันที่คาดว่าจะนำมาคืน</small>
                    </div>
                  </div>

                  <div class="row g-3">
                    <div class="col-md-7">
                      <label class="form-label small fw-semibold text-dark mb-1">
                        วัตถุประสงค์ในการยืม <span class="text-danger">*</span>
                      </label>
                      <textarea
                        v-model="form.objective"
                        class="form-control modern-textarea"
                        rows="3"
                        required
                        placeholder="เช่น ใช้สำหรับอบรม, ออกหน่วยแพทย์เคลื่อนที่, ทดแทนเครื่องเดิมที่ส่งซ่อม..."
                      ></textarea>
                    </div>

                    <div class="col-md-5">
                      <label class="form-label small fw-semibold text-dark mb-1">
                        วันที่คาดว่าจะคืน <span class="text-danger">*</span>
                      </label>
                      <div class="input-group input-group-modern mb-2">
                        <span class="input-group-text">
                          <i class="bi bi-calendar-event-fill"></i>
                        </span>
                        <input
                          type="date"
                          v-model="form.expected_return_date"
                          class="form-control"
                          required
                          :min="minDate"
                        />
                      </div>
                      <div class="d-flex flex-wrap gap-1 mb-2">
                        <button
                          v-for="preset in datePresets"
                          :key="preset.days"
                          type="button"
                          class="btn btn-sm preset-btn rounded-pill px-2 py-1"
                          :class="{ active: form.expected_return_date === getPresetDate(preset.days) }"
                          @click="form.expected_return_date = getPresetDate(preset.days)"
                        >
                          {{ preset.label }}
                        </button>
                      </div>
                      <div v-if="thaiReturnDateInfo" class="thai-date-pill">
                        <i class="bi bi-calendar-check-fill me-1"></i>
                        {{ thaiReturnDateInfo }}
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Form Footer -->
                <div class="pt-3 border-top d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3">
                  <div class="small text-muted">
                    <i class="bi bi-info-circle-fill text-purple me-1"></i>
                    เมื่อส่งคำขอแล้ว ระบบจะแจ้งเตือนไปยังเจ้าหน้าที่ไอทีทันที
                  </div>
                  <button
                    type="submit"
                    class="btn-submit-pill px-4 py-2 fw-bold d-inline-flex align-items-center gap-2"
                    :disabled="loading || !isFormReady"
                  >
                    <span v-if="loading" class="spinner-border spinner-border-sm"></span>
                    <i v-else class="bi bi-send-fill"></i>
                    <span>{{ loading ? 'กำลังส่งคำขอ...' : 'ส่งคำขอยืมอุปกรณ์' }}</span>
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>

        <!-- Right: Sticky Live Summary Panel -->
        <div class="col-lg-4">
          <div class="card summary-card border-0 rounded-4 overflow-hidden sticky-lg-top" style="top: 96px">
            <div class="summary-header p-3 px-4 text-white">
              <div class="d-flex align-items-center gap-2 fw-bold">
                <i class="bi bi-clipboard-check-fill fs-5"></i>
                <span>สรุปคำขอยืม</span>
              </div>
              <small class="text-white-50">ตรวจสอบข้อมูลก่อนกดส่งคำขอ</small>
            </div>
            <div class="card-body p-4 bg-white">
              <div class="summary-row mb-3">
                <div class="summary-label">ผู้ขอยืม</div>
                <div class="fw-bold text-dark">{{ form.borrower_name || '-' }}</div>
                <div class="small text-muted">{{ form.department || '-' }}</div>
                <div v-if="form.phone" class="small text-purple mt-1">
                  <i class="bi bi-telephone me-1"></i>{{ form.phone }}
                </div>
              </div>

              <div class="summary-row mb-3 pt-3 border-top">
                <div class="summary-label mb-1">อุปกรณ์ที่เลือก</div>
                <div v-if="selectedAsset" class="p-2 rounded-3 selected-summary-box d-flex align-items-center gap-2">
                  <img
                    v-if="selectedAsset.image_path && !failedImages[selectedAsset.id]"
                    :src="getImageUrl(selectedAsset.image_path)"
                    class="rounded-2 border bg-white object-fit-cover flex-shrink-0"
                    style="width: 44px; height: 44px"
                    @error="onAssetImgError(selectedAsset.id)"
                  />
                  <div
                    v-else
                    class="rounded-2 bg-white border text-purple d-flex align-items-center justify-content-center flex-shrink-0"
                    style="width: 44px; height: 44px"
                  >
                    <i class="bi bi-pc-display"></i>
                  </div>
                  <div class="min-w-0">
                    <div class="badge-purple-soft rounded-pill px-2 py-0 mb-1 d-inline-block" style="font-size: 0.7rem">
                      {{ selectedAsset.asset_code }}
                    </div>
                    <div class="small fw-bold text-dark text-truncate">{{ selectedAsset.name }}</div>
                  </div>
                </div>
                <div v-else class="small text-muted fst-italic">ยังไม่ได้เลือกอุปกรณ์</div>
              </div>

              <div class="summary-row mb-3 pt-3 border-top">
                <div class="summary-label">กำหนดส่งคืน</div>
                <div class="fw-bold text-dark">{{ thaiReturnDateInfo || 'ยังไม่ได้ระบุวันที่' }}</div>
              </div>

              <div class="summary-row pt-3 border-top">
                <div class="summary-label">ความพร้อมของข้อมูล</div>
                <div class="d-flex flex-column gap-1 mt-1 small">
                  <div :class="form.borrower_name && form.department ? 'text-success fw-medium' : 'text-muted'">
                    <i class="bi me-1" :class="form.borrower_name && form.department ? 'bi-check-circle-fill' : 'bi-circle'"></i>
                    ข้อมูลผู้ขอยืมและหน่วยงาน
                  </div>
                  <div :class="selectedAsset ? 'text-success fw-medium' : 'text-muted'">
                    <i class="bi me-1" :class="selectedAsset ? 'bi-check-circle-fill' : 'bi-circle'"></i>
                    เลือกอุปกรณ์สำรอง
                  </div>
                  <div :class="form.objective.trim() ? 'text-success fw-medium' : 'text-muted'">
                    <i class="bi me-1" :class="form.objective.trim() ? 'bi-check-circle-fill' : 'bi-circle'"></i>
                    ระบุวัตถุประสงค์ในการยืม
                  </div>
                  <div :class="form.expected_return_date ? 'text-success fw-medium' : 'text-muted'">
                    <i class="bi me-1" :class="form.expected_return_date ? 'bi-check-circle-fill' : 'bi-circle'"></i>
                    กำหนดวันส่งคืน
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ================= TAB 2: MY LOAN HISTORY ================= -->
      <div v-show="activeTab === 'history'">
        <div class="card main-form-card border-0 rounded-4 overflow-hidden">
          <div class="card-top-accent"></div>
          <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
              <div>
                <h5 class="fw-bold text-dark mb-0">
                  <i class="bi bi-clock-history text-purple me-2"></i>ประวัติการขอยืมอุปกรณ์ของฉัน
                </h5>
                <small class="text-muted">แสดงรายการคำขอทั้งหมดของ {{ form.borrower_name || 'ผู้ใช้งานปัจจุบัน' }}</small>
              </div>
              <button
                type="button"
                class="btn btn-sm btn-outline-purple rounded-pill px-3"
                @click="fetchMyLoans"
                :disabled="loadingLoans"
              >
                <i class="bi bi-arrow-clockwise me-1"></i>รีเฟรช
              </button>
            </div>

            <div v-if="loadingLoans" class="text-center py-5 text-muted">
              <div class="spinner-border text-purple mb-2"></div>
              <div class="small">กำลังโหลดประวัติการขอยืม...</div>
            </div>

            <div v-else-if="myLoans.length === 0" class="text-center py-5">
              <i class="bi bi-inbox fs-1 text-muted opacity-50 d-block mb-2"></i>
              <h6 class="fw-bold text-dark mb-1">ยังไม่มีประวัติการขอยืมอุปกรณ์</h6>
              <p class="text-muted small mb-3">เมื่อส่งคำขอยืมแล้ว สามารถติดตามสถานะการอนุมัติได้ที่หน้านี้</p>
              <button type="button" class="btn-submit-pill px-4 py-2 small fw-semibold" @click="activeTab = 'form'">
                <i class="bi bi-plus-circle me-1"></i>ยื่นคำขอยืมใหม่
              </button>
            </div>

            <div v-else class="table-responsive">
              <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light text-secondary">
                  <tr>
                    <th class="ps-3">อุปกรณ์</th>
                    <th>วัตถุประสงค์</th>
                    <th class="text-nowrap">วันที่ขอยืม</th>
                    <th class="text-nowrap">กำหนดคืน</th>
                    <th class="text-center">สถานะ</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="loan in myLoans" :key="loan.id">
                    <td class="ps-3">
                      <div class="d-flex align-items-center gap-2">
                        <img
                          v-if="loan.asset_image_path"
                          :src="getImageUrl(loan.asset_image_path)"
                          class="rounded-2 border object-fit-cover flex-shrink-0"
                          style="width: 42px; height: 42px"
                        />
                        <div
                          v-else
                          class="rounded-2 bg-purple-soft text-purple d-flex align-items-center justify-content-center flex-shrink-0"
                          style="width: 42px; height: 42px"
                        >
                          <i class="bi bi-pc-display"></i>
                        </div>
                        <div>
                          <span class="asset-code-chip d-inline-block mb-1">{{ loan.asset_code || '-' }}</span>
                          <div class="fw-bold text-dark">{{ loan.asset_name || '-' }}</div>
                        </div>
                      </div>
                    </td>
                    <td style="max-width: 280px;">{{ loan.objective || '-' }}</td>
                    <td class="text-nowrap">{{ formatThaiShortDate(loan.borrow_date || loan.created_at) }}</td>
                    <td class="text-nowrap">
                      <span :class="{ 'text-danger fw-bold': isOverdue(loan) }">
                        {{ formatThaiShortDate(loan.expected_return_date) }}
                      </span>
                    </td>
                    <td class="text-center">
                      <span class="badge rounded-pill px-3 py-2" :class="loanStatusMeta(loan).cls">
                        {{ loanStatusMeta(loan).label }}
                      </span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Custom Cloud-Wave Confirm / Status Modal -->
    <transition name="cw-pop">
      <div
        v-if="dialog.open"
        class="cw-backdrop d-flex align-items-center justify-content-center p-3"
        @click.self="closeDialog"
      >
        <div class="cw-card position-relative overflow-hidden" role="dialog" aria-modal="true">
          <div class="cw-header position-relative">
            <div class="cw-glow" aria-hidden="true"></div>
            <button
              v-if="!loading"
              type="button"
              class="btn-cw-close"
              @click="closeDialog"
              aria-label="ปิดหน้าต่าง"
            >
              <i class="bi bi-x-lg"></i>
            </button>
            <svg class="cw-wave" viewBox="0 0 500 95" preserveAspectRatio="none" aria-hidden="true">
              <path
                fill="#ffffff"
                d="M0,62 C38,36 88,38 122,64 C158,30 222,26 262,58 C302,28 368,30 404,62 C436,42 472,42 500,58 L500,95 L0,95 Z"
              />
            </svg>
            <div
              class="cw-icon"
              :class="{
                'is-success': dialog.mode === 'success',
                'is-error': dialog.mode === 'error',
                'is-warning': dialog.mode === 'warning'
              }"
            >
              <i
                class="bi"
                :class="
                  dialog.mode === 'confirm'
                    ? 'bi-send-check-fill'
                    : dialog.mode === 'success'
                      ? 'bi-check-lg'
                      : dialog.mode === 'warning'
                        ? 'bi-exclamation-triangle-fill'
                        : 'bi-x-lg'
                "
              ></i>
            </div>
          </div>

          <div class="px-4 pb-4 pt-2 text-center">
            <h4
              class="cw-title mb-2"
              :class="{
                'text-success': dialog.mode === 'success',
                'text-danger': dialog.mode === 'error',
                'text-warning': dialog.mode === 'warning'
              }"
            >
              {{ dialog.title }}
            </h4>

            <template v-if="dialog.mode === 'confirm'">
              <p class="small text-muted mb-3">กรุณาตรวจสอบรายละเอียดคำขอยืมก่อนกดยืนยัน</p>
              <div class="text-start rounded-3 p-3 mb-4 bg-light small border">
                <div class="mb-1"><strong>ผู้ยืม:</strong> {{ form.borrower_name }} ({{ form.department }})</div>
                <div v-if="form.phone" class="mb-1"><strong>เบอร์โทร:</strong> {{ form.phone }}</div>
                <div class="mb-1">
                  <strong>อุปกรณ์:</strong> [{{ selectedAsset?.asset_code }}] {{ selectedAsset?.name }}
                </div>
                <div class="mb-1"><strong>วัตถุประสงค์:</strong> {{ form.objective }}</div>
                <div><strong>กำหนดคืน:</strong> {{ thaiReturnDateInfo }}</div>
              </div>
              <div class="d-flex justify-content-center gap-2">
                <button type="button" class="btn-cw-cancel" @click="closeDialog" :disabled="loading">
                  แก้ไขข้อมูล
                </button>
                <button type="button" class="btn-submit-pill px-4 py-2 fw-bold" @click="submitRequest" :disabled="loading">
                  <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>
                  {{ loading ? 'กำลังส่ง...' : 'ยืนยันส่งคำขอ' }}
                </button>
              </div>
            </template>

            <template v-else>
              <p class="small text-muted mb-4">{{ dialog.message }}</p>
              <div class="d-flex justify-content-center gap-2">
                <button
                  v-if="dialog.mode === 'success'"
                  type="button"
                  class="btn-cw-cancel"
                  @click="closeDialog"
                >
                  ยืมรายการอื่นเพิ่ม
                </button>
                <button
                  v-if="dialog.mode === 'success'"
                  type="button"
                  class="btn-submit-pill px-4 py-2 fw-bold"
                  @click="viewHistoryAfterSubmit"
                >
                  ดูประวัติคำขอ
                </button>
                <button
                  v-else
                  type="button"
                  class="btn-submit-pill px-4 py-2 fw-bold"
                  @click="closeDialog"
                >
                  ตกลง
                </button>
              </div>
            </template>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>

<script>
import axios from 'axios';

export default {
  name: 'ComputerLoanForm',
  data() {
    return {
      activeTab: 'form',
      loadingAssets: false,
      loadingLoans: false,
      availableAssets: [],
      failedImages: {},
      myLoans: [],
      staffList: [],
      departmentList: [],
      assetSearch: '',
      datePresets: [
        { label: '+3 วัน', days: 3 },
        { label: '+7 วัน', days: 7 },
        { label: '+14 วัน', days: 14 },
        { label: '+30 วัน', days: 30 }
      ],
      profileDefaults: {
        fullname: '',
        department: '',
        phone: ''
      },
      form: {
        borrower_name: '',
        department: '',
        phone: '',
        asset_id: '',
        objective: '',
        expected_return_date: ''
      },
      loading: false,
      dialog: {
        open: false,
        mode: 'confirm',
        title: '',
        message: ''
      }
    };
  },
  computed: {
    minDate() {
      return new Date().toLocaleDateString('en-CA');
    },
    selectedAsset() {
      if (!this.form.asset_id) return null;
      return this.availableAssets.find((a) => String(a.id) === String(this.form.asset_id)) || null;
    },
    filteredAssets() {
      const q = this.assetSearch.trim().toLowerCase();
      if (!q) return this.availableAssets;
      return this.availableAssets.filter((a) =>
        [a.asset_code, a.name, a.type, a.brand, a.model, a.spec_cpu, a.spec_ram]
          .filter(Boolean)
          .some((field) => String(field).toLowerCase().includes(q))
      );
    },
    isFormReady() {
      return Boolean(
        this.form.borrower_name.trim() &&
          this.form.department.trim() &&
          this.form.asset_id &&
          this.form.objective.trim() &&
          this.form.expected_return_date
      );
    },
    thaiReturnDateInfo() {
      if (!this.form.expected_return_date) return '';
      const target = new Date(`${this.form.expected_return_date}T00:00:00`);
      if (Number.isNaN(target.getTime())) return '';
      const today = new Date(`${this.minDate}T00:00:00`);
      const diffDays = Math.round((target - today) / (1000 * 60 * 60 * 24));
      const thaiDate = target.toLocaleDateString('th-TH', {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        year: 'numeric'
      });
      if (diffDays === 0) return `ภายในวันนี้ (${thaiDate})`;
      if (diffDays > 0) return `${thaiDate} (ยืม ${diffDays} วัน)`;
      return thaiDate;
    }
  },
  mounted() {
    this.initPage();
  },
  methods: {
    async initPage() {
      await this.fetchUserProfile();
      await Promise.all([this.fetchAssets(), this.fetchStaff(), this.fetchDepartments(), this.fetchMyLoans()]);
    },
    async fetchUserProfile() {
      try {
        const res = await axios.get('/api-hosoffice/get_user_profile.php');
        if (res.data?.status === 'success') {
          this.profileDefaults = {
            fullname: res.data.fullname || '',
            department: res.data.department || '',
            phone: res.data.phone || res.data.HR_PHONE || ''
          };
          if (!this.form.borrower_name) this.form.borrower_name = this.profileDefaults.fullname;
          if (!this.form.department) this.form.department = this.profileDefaults.department;
          if (!this.form.phone && this.profileDefaults.phone) this.form.phone = this.profileDefaults.phone;
        }
      } catch {
        // non-blocking
      }
    },
    getPresetDate(days) {
      const d = new Date();
      d.setDate(d.getDate() + days);
      return d.toLocaleDateString('en-CA');
    },
    async fetchStaff() {
      try {
        const res = await axios.get('/api-hosoffice/get_all_staff.php');
        if (res.data.status === 'success') {
          this.staffList = res.data.data;
        }
      } catch (error) {
        console.error('Error fetching staff:', error);
      }
    },
    async fetchDepartments() {
      try {
        const res = await axios.get('/api-hosoffice/get_departments.php');
        if (res.data.status === 'success') {
          this.departmentList = res.data.data;
        }
      } catch (error) {
        console.error('Error fetching departments:', error);
      }
    },
    onStaffSelected() {
      const selectedStaff = this.staffList.find((s) => s.FULLNAME === this.form.borrower_name);
      if (selectedStaff) {
        if (selectedStaff.HR_DEPARTMENT_SUB_NAME) {
          this.form.department = selectedStaff.HR_DEPARTMENT_SUB_NAME;
        }
        if (selectedStaff.HR_PHONE && !this.form.phone) {
          this.form.phone = selectedStaff.HR_PHONE;
        }
      }
    },
    onAssetImgError(id) {
      this.failedImages = { ...this.failedImages, [id]: true };
    },
    getImageUrl(path) {
      if (!path) return '';
      if (path.startsWith('http')) return path;
      const clean = String(path).replace(/^\/+/, '');
      const baseUrl = import.meta.env.VITE_BACKEND_URL || '';
      if (baseUrl) {
        return `${baseUrl.replace(/\/+$/, '')}/vue-app/vite-digital/${clean}`;
      }
      return `/${clean}`;
    },
    async fetchAssets() {
      this.loadingAssets = true;
      try {
        const res = await axios.get('/api-digital/asset/get_assets.php?status=Spare&available_for_loan=1');
        if (res.data.status === 'success') {
          this.availableAssets = res.data.data || [];
        }
      } catch (error) {
        console.error('Error fetching assets:', error);
      } finally {
        this.loadingAssets = false;
      }
    },
    async fetchMyLoans() {
      const name = (this.profileDefaults.fullname || this.form.borrower_name || '').trim();
      if (!name) return;
      this.loadingLoans = true;
      try {
        const res = await axios.get('/api-digital/computer_loan/get_loans.php', {
          params: { borrower_name: name }
        });
        if (res.data?.success) {
          this.myLoans = res.data.data || [];
        }
      } catch (error) {
        console.error('Error fetching loan history:', error);
      } finally {
        this.loadingLoans = false;
      }
    },
    switchToHistory() {
      this.activeTab = 'history';
      this.fetchMyLoans();
    },
    formatThaiShortDate(val) {
      if (!val) return '-';
      const dateStr = String(val).slice(0, 10);
      const d = new Date(`${dateStr}T00:00:00`);
      if (Number.isNaN(d.getTime())) return val;
      return d.toLocaleDateString('th-TH', { day: 'numeric', month: 'short', year: 'numeric' });
    },
    isOverdue(loan) {
      const st = String(loan.status || '').toLowerCase();
      if (!['approved', 'borrowed'].includes(st)) return false;
      const ret = String(loan.expected_return_date || '').slice(0, 10);
      return ret !== '' && ret < this.minDate;
    },
    loanStatusMeta(loan) {
      const st = String(loan.status || '').toLowerCase();
      if (this.isOverdue(loan)) return { label: 'เกินกำหนดคืน', cls: 'bg-danger-subtle text-danger' };
      if (st === 'pending') return { label: 'รออนุมัติ', cls: 'bg-warning-subtle text-warning-emphasis' };
      if (st === 'approved' || st === 'borrowed') return { label: 'กำลังยืม', cls: 'bg-primary-subtle text-primary' };
      if (st === 'returned') return { label: 'คืนแล้ว', cls: 'bg-success-subtle text-success' };
      if (st === 'rejected' || st === 'cancelled') return { label: 'ไม่อนุมัติ/ยกเลิก', cls: 'bg-secondary-subtle text-secondary' };
      return { label: loan.status || '-', cls: 'bg-light text-dark border' };
    },
    openConfirmModal() {
      if (!this.form.asset_id) {
        this.dialog = {
          open: true,
          mode: 'warning',
          title: 'กรุณาเลือกอุปกรณ์',
          message: 'โปรดคลิกเลือกการ์ดอุปกรณ์คอมพิวเตอร์สำรองที่ต้องการยืม'
        };
        return;
      }
      if (!this.isFormReady) {
        this.dialog = {
          open: true,
          mode: 'warning',
          title: 'กรอกข้อมูลไม่ครบถ้วน',
          message: 'โปรดระบุชื่อผู้ยืม หน่วยงาน วัตถุประสงค์ และวันที่คาดว่าจะคืนให้ครบถ้วน'
        };
        return;
      }
      this.dialog = {
        open: true,
        mode: 'confirm',
        title: 'ยืนยันการส่งคำขอยืม',
        message: ''
      };
    },
    closeDialog() {
      if (this.loading) return;
      this.dialog.open = false;
    },
    viewHistoryAfterSubmit() {
      this.dialog.open = false;
      this.switchToHistory();
    },
    async submitRequest() {
      this.loading = true;
      try {
        const res = await axios.post('/api-digital/computer_loan/request_loan.php', this.form);
        if (res.data.success) {
          this.form = {
            borrower_name: this.profileDefaults.fullname || this.form.borrower_name,
            department: this.profileDefaults.department || this.form.department,
            phone: this.profileDefaults.phone || this.form.phone,
            asset_id: '',
            objective: '',
            expected_return_date: ''
          };
          this.dialog = {
            open: true,
            mode: 'success',
            title: 'ส่งคำขอยืมสำเร็จ!',
            message: 'ระบบแจ้งเตือนไปยังเจ้าหน้าที่ไอทีเรียบร้อยแล้ว สามารถติดตามสถานะได้ในแท็บประวัติการขอยืม'
          };
          await Promise.all([this.fetchAssets(), this.fetchMyLoans()]);
        } else {
          throw new Error(res.data.message);
        }
      } catch (error) {
        this.dialog = {
          open: true,
          mode: 'error',
          title: 'ไม่สามารถส่งคำขอได้',
          message: error.response?.data?.message || error.message || 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์'
        };
      } finally {
        this.loading = false;
      }
    }
  }
};
</script>

<style scoped>
.loan-page {
  background: linear-gradient(180deg, #faf8ff 0%, #ffffff 42%, #f7f4ff 100%);
}

.text-purple {
  color: #6a00f4 !important;
}

.bg-purple-soft,
.badge-purple-soft {
  background-color: #f3e8ff;
  color: #5e00eb;
  border: 1px solid #e9d5ff;
}

.btn-white {
  background: #ffffff;
}

.btn-outline-purple {
  color: #6a00f4;
  border: 1.5px solid #c4b5fd;
  background: #ffffff;
}

.btn-outline-purple:hover {
  background: #f5f3ff;
  color: #5e00eb;
}

.hero-icon-wrap {
  width: 50px;
  height: 50px;
  border-radius: 16px;
  background: linear-gradient(135deg, #8b2cf5 0%, #5e00eb 60%, #3c099c 100%);
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.45rem;
  flex-shrink: 0;
  box-shadow: 0 10px 22px rgba(94, 0, 235, 0.28) !important;
}

/* Mode Pills */
.mode-pill {
  border: 1.5px solid #e6dff9;
  background: #ffffff;
  color: #5b5470;
  border-radius: 999px;
  padding: 8px 18px;
  font-size: 0.88rem;
  font-weight: 600;
  transition: all 0.2s ease;
  box-shadow: 0 2px 8px rgba(94, 0, 235, 0.04);
}

.mode-pill:hover {
  border-color: #8b2cf5;
  color: #5e00eb;
}

.mode-pill.active {
  background: linear-gradient(135deg, #8b2cf5 0%, #5e00eb 100%);
  border-color: transparent;
  color: #ffffff;
  box-shadow: 0 8px 18px rgba(94, 0, 235, 0.28);
}

.tab-count-badge {
  background: rgba(255, 255, 255, 0.26);
  padding: 1px 7px;
  border-radius: 999px;
  font-size: 0.72rem;
}

.mode-pill:not(.active) .tab-count-badge {
  background: #f3e8ff;
  color: #5e00eb;
}

/* Main Card & Top Accent */
.main-form-card {
  background: #ffffff;
  border: 1.5px solid #ede9fe !important;
  box-shadow: 0 16px 40px rgba(74, 12, 182, 0.08);
}

.card-top-accent {
  height: 5px;
  background: linear-gradient(90deg, #9d4edd 0%, #6a00f4 50%, #3c099c 100%);
}

.section-title {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.step-badge {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: linear-gradient(135deg, #9d4edd 0%, #5e00eb 100%);
  color: #ffffff;
  font-weight: 700;
  font-size: 0.9rem;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  box-shadow: 0 4px 12px rgba(94, 0, 235, 0.25);
}

/* Modern Inputs */
.input-group-modern .input-group-text {
  background-color: #faf7ff;
  border-color: #ddd6fe;
  color: #7c3aed;
  border-top-left-radius: 12px;
  border-bottom-left-radius: 12px;
}

.input-group-modern .form-control {
  border-color: #ddd6fe;
  border-top-right-radius: 12px;
  border-bottom-right-radius: 12px;
  padding-top: 0.55rem;
  padding-bottom: 0.55rem;
}

.input-group-modern .form-control:focus,
.modern-textarea:focus {
  border-color: #7b2ff7;
  box-shadow: 0 0 0 0.2rem rgba(123, 47, 247, 0.14);
}

.modern-textarea {
  border-color: #ddd6fe;
  border-radius: 12px;
  padding: 0.75rem 0.9rem;
}

/* Asset Search & Card Grid */
.search-asset-wrap {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 2px 12px;
  border-radius: 999px;
  border: 1.5px solid #e6dff9;
  background: #faf7ff;
  min-width: 210px;
}

.empty-assets-box {
  background: #faf7ff;
  border: 1.5px dashed #d8b4fe;
}

.asset-pick-card {
  position: relative;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  min-width: 0;
  border: 1.5px solid #ede9fe;
  border-radius: 16px;
  background: #ffffff;
  padding: 14px;
  transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
  box-shadow: 0 4px 12px rgba(94, 0, 235, 0.04);
}

.asset-title-clamp {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  line-height: 1.35;
  overflow-wrap: anywhere;
}

.asset-pick-card:hover {
  transform: translateY(-3px);
  border-color: #a78bfa;
  box-shadow: 0 12px 24px rgba(94, 0, 235, 0.1);
}

.asset-pick-card.is-selected {
  border-color: #6a00f4;
  background: linear-gradient(145deg, #ffffff 0%, #f5f0ff 100%);
  box-shadow: 0 10px 24px rgba(94, 0, 235, 0.18), 0 0 0 2px rgba(106, 0, 244, 0.14);
}

.asset-selected-check {
  position: absolute;
  top: 10px;
  right: 10px;
  width: 24px;
  height: 24px;
  border-radius: 50%;
  background: linear-gradient(135deg, #8b2cf5 0%, #5e00eb 100%);
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.8rem;
  box-shadow: 0 4px 10px rgba(94, 0, 235, 0.35);
}

.asset-thumb {
  width: 48px;
  height: 48px;
  object-fit: cover;
  border-radius: 12px;
  flex-shrink: 0;
}

.asset-thumb-placeholder {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  background: #f3e8ff;
  color: #6a00f4;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.35rem;
  flex-shrink: 0;
}

.asset-code-chip {
  font-size: 0.68rem;
  font-weight: 700;
  color: #5e00eb;
  background: #f3e8ff;
  padding: 2px 8px;
  border-radius: 999px;
}

.spec-chip {
  display: inline-flex;
  align-items: center;
  background: #f8f6fe;
  border: 1px solid #ede9fe;
  color: #4c1d95;
  font-size: 0.68rem;
  padding: 2px 7px;
  border-radius: 999px;
}

/* Date Presets & Thai Preview */
.preset-btn {
  background-color: #f8f6fe;
  color: #5b5470;
  border: 1px solid #e6dff9;
  font-size: 0.74rem;
  transition: all 0.15s ease;
}

.preset-btn:hover {
  background-color: #ede9fe;
  color: #5e00eb;
}

.preset-btn.active {
  background: linear-gradient(135deg, #8b2cf5 0%, #5e00eb 100%);
  color: #ffffff;
  border-color: transparent;
  font-weight: 600;
}

.thai-date-pill {
  display: inline-flex;
  align-items: center;
  font-size: 0.78rem;
  font-weight: 600;
  color: #5e00eb;
  background: #f3e8ff;
  padding: 4px 12px;
  border-radius: 999px;
}

/* Submit Pill Button */
.btn-submit-pill {
  border: none;
  border-radius: 999px;
  background: linear-gradient(90deg, #9d4edd 0%, #6507f2 55%, #480ca8 100%);
  color: #ffffff;
  font-size: 0.92rem;
  box-shadow: 0 10px 22px rgba(98, 0, 234, 0.3);
  transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
}

.btn-submit-pill:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 14px 26px rgba(98, 0, 234, 0.38);
  filter: brightness(1.04);
}

.btn-submit-pill:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

/* Summary Card */
.summary-card {
  border: 1.5px solid #ede9fe !important;
  box-shadow: 0 16px 38px rgba(74, 12, 182, 0.09);
}

.summary-header {
  background: linear-gradient(135deg, #8b2cf5 0%, #5e00eb 55%, #3c099c 100%);
}

.summary-label {
  font-size: 0.74rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #7c7496;
  margin-bottom: 2px;
}

.selected-summary-box {
  background: #faf7ff;
  border: 1px solid #ddd6fe;
}

/* Cloud-Wave Modal */
.cw-backdrop {
  position: fixed;
  inset: 0;
  z-index: 2050;
  background: rgba(23, 11, 56, 0.48);
  backdrop-filter: blur(6px);
}

.cw-card {
  width: 100%;
  max-width: 440px;
  background: #ffffff;
  border-radius: 26px;
  box-shadow: 0 28px 65px rgba(58, 8, 150, 0.3);
}

.cw-header {
  height: 120px;
  background: linear-gradient(135deg, #8b2cf5 0%, #5e00eb 52%, #3c099c 100%);
}

.cw-glow {
  position: absolute;
  top: -30px;
  right: 12%;
  width: 140px;
  height: 110px;
  background: radial-gradient(circle, rgba(56, 189, 248, 0.4) 0%, rgba(123, 47, 247, 0) 70%);
}

.cw-wave {
  position: absolute;
  bottom: -1px;
  left: 0;
  width: 100%;
  height: 58px;
}

.btn-cw-close {
  position: absolute;
  top: 12px;
  right: 12px;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  border: none;
  background: rgba(255, 255, 255, 0.18);
  color: #ffffff;
}

.cw-icon {
  position: absolute;
  left: 50%;
  bottom: 4px;
  transform: translateX(-50%);
  width: 62px;
  height: 62px;
  border-radius: 18px;
  background: linear-gradient(135deg, #9d4edd 0%, #5a00e6 100%);
  border: 4px solid #ffffff;
  color: #ffffff;
  font-size: 1.55rem;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 10px 22px rgba(90, 0, 230, 0.32);
}

.cw-icon.is-success {
  background: linear-gradient(135deg, #10b981 0%, #059669 100%);
}

.cw-icon.is-warning {
  background: linear-gradient(135deg, #fbbf24 0%, #f97316 100%);
}

.cw-icon.is-error {
  background: linear-gradient(135deg, #ff4d6d 0%, #e11d48 100%);
}

.cw-title {
  font-size: 1.4rem;
  font-weight: 800;
  color: #6a00f4;
}

.btn-cw-cancel {
  padding: 9px 20px;
  border-radius: 999px;
  border: 1.5px solid #e4dcf7;
  background: #f8f6fe;
  color: #645c7c;
  font-size: 0.9rem;
  font-weight: 600;
}

.cw-pop-enter-active,
.cw-pop-leave-active {
  transition: opacity 0.22s ease;
}
.cw-pop-enter-from,
.cw-pop-leave-to {
  opacity: 0;
}
</style>
