<template>
  <div class="page-container min-vh-100 py-5">
    <div class="container-xxl">
      <!-- Profile Loading Skeleton (prevents layout jump on initial load) -->
      <div v-if="loadingProfile && !userProfile.fullname" class="row justify-content-center mb-5">
        <div class="col-12 d-flex justify-content-center">
          <div class="profile-card profile-skeleton-card p-4 p-md-5 rounded-5 position-relative overflow-hidden d-flex flex-column flex-md-row align-items-center gap-4">
            <div class="skeleton-shimmer rounded-circle flex-shrink-0" style="width: 140px; height: 140px;"></div>
            <div class="flex-grow-1 w-100 text-center text-md-start">
              <div class="skeleton-shimmer rounded-pill mb-2 mx-auto mx-md-0" style="width: 130px; height: 18px;"></div>
              <div class="skeleton-shimmer rounded-pill mb-3 mx-auto mx-md-0" style="width: 260px; height: 34px;"></div>
              <div class="skeleton-shimmer rounded-pill mb-2 mx-auto mx-md-0" style="width: 190px; height: 22px;"></div>
              <div class="skeleton-shimmer rounded-pill mx-auto mx-md-0" style="width: 170px; height: 34px;"></div>
            </div>
          </div>
        </div>
      </div>

      <!-- User Profile Header -->
      <div v-else-if="userProfile.fullname" class="row justify-content-center mb-5 fade-in-up">
        <div class="col-12 d-flex justify-content-center">
          <div
            class="profile-card p-4 p-md-5 rounded-5 text-white position-relative overflow-hidden"
          >
            <div class="profile-glow-spot" aria-hidden="true"></div>
            <div class="bg-decoration-circle-1"></div>
            <div class="bg-decoration-circle-2"></div>

            <!-- Soft Cloud Wave Accent at Bottom Right of Banner -->
            <svg
              class="profile-cloud-accent"
              viewBox="0 0 1200 110"
              preserveAspectRatio="none"
              aria-hidden="true"
            >
              <path
                fill="rgba(255, 255, 255, 0.08)"
                d="M0,110 L420,110 C465,78 535,74 585,96 C635,62 725,58 785,88 C845,52 940,50 1005,82 C1065,48 1145,46 1200,72 L1200,110 Z"
              />
            </svg>

            <!-- Animated ECG / Heartbeat Line -->
            <svg
              class="profile-ecg-bg"
              viewBox="0 0 1200 220"
              preserveAspectRatio="none"
              aria-hidden="true"
            >
              <defs>
                <filter id="ecgGlow" x="-10%" y="-30%" width="120%" height="160%">
                  <feGaussianBlur stdDeviation="3.5" result="blur" />
                  <feMerge>
                    <feMergeNode in="blur" />
                    <feMergeNode in="SourceGraphic" />
                  </feMerge>
                </filter>
              </defs>
              <path
                class="ecg-track"
                d="M0,120 L210,120 L235,120 L250,95 L268,145 L288,38 L310,185 L330,90 L345,120 L490,120 L515,120 L530,102 L546,138 L565,28 L586,192 L608,82 L624,120 L820,120 L842,120 L856,100 L872,142 L890,42 L910,178 L930,95 L945,120 L1200,120"
              />
              <path
                class="ecg-pulse"
                filter="url(#ecgGlow)"
                d="M0,120 L210,120 L235,120 L250,95 L268,145 L288,38 L310,185 L330,90 L345,120 L490,120 L515,120 L530,102 L546,138 L565,28 L586,192 L608,82 L624,120 L820,120 L842,120 L856,100 L872,142 L890,42 L910,178 L930,95 L945,120 L1200,120"
              />
            </svg>

            <div class="d-flex flex-column flex-md-row align-items-center position-relative z-1">
              <div class="me-md-5 mb-4 mb-md-0 position-relative">
                <div class="avatar-ring p-1 rounded-circle bg-white bg-opacity-25 backdrop-blur">
                  <div class="avatar-circle">
                    <img
                      v-if="userProfile.image"
                      :src="userProfile.image"
                      alt="Profile"
                      class="profile-img"
                    />
                    <i v-else class="bi bi-person-fill text-white fs-1"></i>
                  </div>
                </div>
                <div class="status-badge">
                  <span class="visually-hidden">Online</span>
                </div>
              </div>
              <div class="text-center text-md-start">
                <h5 class="text-white-50 text-uppercase fw-bold letter-spacing-1 mb-2">
                  ยินดีต้อนรับกลับ,
                </h5>
                <h2 class="display-6 fw-bold mb-2 text-white">{{ userProfile.fullname }}</h2>
                <div class="d-flex flex-column align-items-center align-items-md-start gap-2 mt-1">
                  <div
                    v-if="userProfile.position"
                    class="text-white fw-semibold fs-5 d-inline-flex align-items-center gap-2"
                  >
                    <i class="bi bi-person-badge-fill"></i>
                    <span>{{ userProfile.position }}{{ userProfile.hr_level_name || '' }}</span>
                  </div>
                  <div
                    v-if="userProfile.department"
                    class="dept-pill d-inline-flex align-items-center rounded-pill px-4 py-2 shadow-sm"
                  >
                    <i class="bi bi-building-fill me-2 fs-5 text-purple-theme"></i>
                    <span class="fs-6 fw-semibold text-dept-label">{{ userProfile.department }}</span>
                  </div>
                </div>
              </div>
              <div class="ms-md-auto mt-4 mt-md-0">
                <button
                  @click="logout"
                  class="btn btn-logout-pill btn-lg rounded-pill px-4 fw-bold d-flex align-items-center gap-2 hover-scale"
                >
                  <i class="bi bi-box-arrow-right"></i>
                  <span>ออกจากระบบ</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Menu Grid -->
      <div class="row justify-content-center g-4 fade-in-up delay-100">
        <div class="col-12" ref="menuGrid">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 px-2">
            <div class="d-flex align-items-center">
              <div class="section-accent-bar rounded-pill me-3"></div>
              <h4 class="fw-bold text-dark m-0">เมนูหลัก</h4>
              <span
                v-if="(menuSearch.trim() !== '' || activeCategory !== 'all') && visibleMenuCount >= 0"
                class="badge bg-primary-subtle text-primary rounded-pill ms-2 px-2 py-1"
              >
                พบ {{ visibleMenuCount }} เมนู
              </span>
            </div>
            <div class="search-pill-box input-group rounded-pill overflow-hidden bg-white" style="max-width: 350px;">
              <span class="input-group-text bg-white border-0 ps-3 text-purple-theme">
                <i class="bi bi-search"></i>
              </span>
              <input
                type="text"
                class="form-control border-0 shadow-none bg-white"
                v-model="menuSearch"
                placeholder="ค้นหาเมนู... (เช่น เบิกวัสดุ, ตารางเวร)"
                @keydown.esc="menuSearch = ''"
              />
              <button
                v-if="menuSearch"
                type="button"
                class="btn btn-link text-muted border-0 pe-3 text-decoration-none"
                @click="menuSearch = ''"
                title="ล้างคำค้นหา"
              >
                <i class="bi bi-x-circle-fill"></i>
              </button>
            </div>
          </div>

          <!-- Category Quick Filter Pills -->
          <div v-if="visibleCategories.length > 1" class="d-flex flex-wrap align-items-center gap-2 mb-4 px-2">
            <button
              v-for="cat in visibleCategories"
              :key="cat.id"
              type="button"
              class="cat-filter-pill"
              :class="{ active: activeCategory === cat.id }"
              @click="activeCategory = cat.id"
            >
              <i :class="cat.icon" class="me-1"></i>{{ cat.label }}
            </button>
            <span class="ms-auto small text-muted d-none d-lg-inline-flex align-items-center gap-1">
              <i class="bi bi-star-fill text-warning"></i> คลิกไอคอนดาวบนการ์ดเพื่อปักหมุดเมนูด่วน
            </span>
          </div>

          <!-- Pinned Quick Access Strip (เมนูด่วนของฉัน) -->
          <div
            v-if="pinnedMenuCards.length > 0 && activeCategory === 'all' && menuSearch.trim() === ''"
            class="pinned-menus-box mb-4 p-3 p-md-4 rounded-4"
          >
            <div class="d-flex align-items-center justify-content-between mb-3">
              <h6 class="fw-bold mb-0 d-flex align-items-center gap-2 text-purple-dark">
                <i class="bi bi-star-fill text-warning"></i>
                <span>เมนูด่วนของฉัน</span>
                <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1">{{ pinnedMenuCards.length }}</span>
              </h6>
              <button
                type="button"
                class="btn btn-sm btn-link text-muted text-decoration-none p-0 small"
                @click="clearAllPins"
              >
                ล้างรายการปักหมุด
              </button>
            </div>
            <div class="row g-3">
              <div
                v-for="pm in pinnedMenuCards"
                :key="'pin-' + pm.key"
                class="col-6 col-md-4 col-lg-3"
              >
                <div
                  class="nav-card pinned-card h-100 rounded-4 p-3 position-relative overflow-hidden cursor-pointer group"
                  :class="pm.accentClass"
                  @click="triggerPinnedMenu(pm.key)"
                >
                  <button
                    type="button"
                    class="pin-star-btn is-pinned"
                    title="เลิกปักหมุดเมนูนี้"
                    @click.stop="togglePinMenu(pm.key)"
                  >
                    <i class="bi bi-star-fill"></i>
                  </button>
                  <span v-if="pm.badgeCount > 0" class="menu-live-badge">
                    {{ pm.badgeCount }} งานค้าง
                  </span>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div class="icon-box-small d-inline-flex align-items-center justify-content-center">
                      <i :class="pm.iconClass"></i>
                    </div>
                    <h6 class="fw-bold mb-1">{{ pm.title }}</h6>
                    <p v-if="pm.subtitle" class="text-muted small">{{ pm.subtitle }}</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Category 1: บริการไอทีและทรัพย์สิน (IT Support & Assets) -->
          <template v-if="showStaffCategory">
            <div class="menu-category-section" data-cat="staff">
            <h6 class="fw-bold text-secondary mb-3 mt-1 border-bottom pb-2">
              <i class="bi bi-pc-display me-2 text-primary"></i>สำหรับเจ้าหน้าที่
            </h6>
            <div class="row g-4 mb-4">
              <!-- ====== GROUP 1: HR & Time ====== -->
              <!-- Access Log -->
              <div
                class="col-6 col-md-4 col-lg-3"
                v-if="hasPermission(['menu_time_in_out', 'backoffice_staff_all'])"
              >
                <div
                  class="nav-card h-100 bg-gradient-green text-white rounded-4 shadow-sm p-4 position-relative overflow-hidden cursor-pointer group"
                  @click="goToFingerScan"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-clock-history fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="เวลาเข้า-ออกงาน">
                      เวลาเข้า-ออกงาน
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      ประวัติลงเวลาและสรุปวันลา
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>
              <!-- ====== GROUP 2: Data & Reports ====== -->
              <!-- Report Status -->
              <div
                class="col-6 col-md-4 col-lg-3"
                v-if="hasPermission(['menu_data_report', 'backoffice_staff_all'])"
              >
                <div
                  class="nav-card h-100 bg-gradient-orange text-white rounded-4 shadow-sm p-4 position-relative overflow-hidden cursor-pointer group"
                  @click="goToReport"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-file-earmark-text-fill fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="ขอข้อมูล/รายงาน">
                      ขอข้อมูล/รายงาน
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      ยื่นคำร้องและติดตามผล
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Report Center -->
              <div
                class="col-6 col-md-4 col-lg-3"
                v-if="hasPermission(['menu_report_center', 'backoffice_staff_all'])"
              >
                <div
                  class="nav-card h-100 bg-gradient-orange text-white rounded-4 shadow-sm p-4 position-relative overflow-hidden cursor-pointer group"
                  @click="goToReportCenter"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-table fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="Report Center">
                      Report Center
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      เรียกดูรายงานและ Export
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- General Maintenance Repair -->
              <div
                class="col-6 col-md-4 col-lg-3"
                v-if="hasPermission(['menu_general_repair', 'backoffice_staff_all'])"
              >
                <div
                  class="nav-card h-100 bg-gradient-teal text-white rounded-4 shadow-sm p-4 position-relative overflow-hidden cursor-pointer group"
                  @click="goToGeneralRepair"
                >
                  <span v-if="menuBadges.general_repair > 0" class="menu-live-badge">
                    {{ menuBadges.general_repair }} งานค้าง
                  </span>
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-wrench-adjustable fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="แจ้งซ่อมบำรุงทั่วไป">
                      แจ้งซ่อมบำรุงทั่วไป
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      อาคาร ครุภัณฑ์ ไฟฟ้า ประปา แอร์
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- ====== GROUP 3: IT ====== -->
              <!-- Computer Repair -->
              <div
                class="col-6 col-md-4 col-lg-3"
                v-if="hasPermission(['menu_computer_repair', 'backoffice_staff_all'])"
              >
                <div
                  class="nav-card h-100 bg-gradient-blue text-white rounded-4 shadow-sm p-4 position-relative overflow-hidden cursor-pointer group"
                  @click="goToComputerRepair"
                >
                  <span v-if="menuBadges.computer_repair > 0" class="menu-live-badge">
                    {{ menuBadges.computer_repair }} งานค้าง
                  </span>
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-tools fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="แจ้งซ่อมคอมพิวเตอร์">
                      แจ้งซ่อมคอมพิวเตอร์
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      ติดตามปัญหาอุปกรณ์
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>

              

              <!-- Computer Loan Form -->
              <div
                class="col-6 col-md-4 col-lg-3"
                v-if="hasPermission(['menu_borrow_it', 'backoffice_staff_all'])"
              >
                <div
                  class="nav-card h-100 bg-gradient-blue text-white rounded-4 shadow-sm p-4 position-relative overflow-hidden cursor-pointer group"
                  @click="goToComputerLoanForm"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-laptop fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="ยืมอุปกรณ์คอมพิวเตอร์">
                      ยืมอุปกรณ์คอมฯ
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      ยื่นคำร้องขอยืมอุปกรณ์
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Central Inventory Requisition (เบิกวัสดุแบบรวมศูนย์) -->
              <div
                class="col-6 col-md-4 col-lg-3"
                v-if="
                  hasPermission([
                    'menu_it_material_req',
                    'menu_gm_material_req',
                    'menu_inventory_req',
                    'backoffice_staff_all'
                  ]) ||
                  isInventoryAdmin ||
                  hasWarehouseAccess
                "
              >
                <div
                  class="nav-card h-100 bg-gradient-teal text-white rounded-4 shadow-sm p-4 position-relative overflow-hidden cursor-pointer group"
                  @click="openRequisitionWarehouseModal"
                >
                  <span v-if="menuBadges.inventory_my_req > 0" class="menu-live-badge">
                    รออนุมัติ {{ menuBadges.inventory_my_req }}
                  </span>
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                      <div
                        class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 d-inline-flex align-items-center justify-content-center backdrop-blur"
                      >
                        <i class="bi bi-boxes fs-4"></i>
                      </div>
                      <span
                        v-if="!menuBadges.inventory_my_req"
                        class="badge bg-white bg-opacity-25 text-white rounded-pill px-2 py-1 fw-bold"
                        style="font-size: 0.65rem"
                      >
                        คลังรวมศูนย์
                      </span>
                    </div>
                    <h6
                      class="fw-bold text-white mb-1 text-truncate"
                      title="เบิกวัสดุแบบรวมศูนย์"
                    >
                      เบิกวัสดุแบบรวมศูนย์
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      เลือกคลังที่ต้องการขอเบิกวัสดุ
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เลือกคลังเบิก
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- ใบประกาศและติดตามการอบรมเจ้าหน้าที่ -->
              <div class="col-6 col-md-4 col-lg-3">
                <div
                  class="nav-card h-100 bg-gradient-indigo text-white rounded-4 shadow-sm p-4 position-relative overflow-hidden cursor-pointer group"
                  @click="$router.push('/training-certificates')"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-award-fill fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="ใบประกาศ / ติดตามอบรม">
                      ใบประกาศ / ติดตามอบรม
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      เก็บใบประกาศและติดตามการอบรม
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Department Shift Schedule (จัดการตารางเวรกลุ่มงาน) -->
              <div class="col-6 col-md-4 col-lg-3" v-if="hasPermission(['administrator', 'backoffice_staff_all']) || hasDeptScheduleAccess">
                <div
                  class="nav-card h-100 bg-gradient-purple text-white rounded-4 shadow-sm p-4 position-relative overflow-hidden cursor-pointer group"
                  @click="openDeptScheduleModal"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-calendar2-week-fill fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="จัดการตารางเวรกลุ่มงาน">
                      จัดการตารางเวรกลุ่มงาน
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      จัดตารางเวรแยกตามกลุ่มงาน
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- เบิกวัสดุการแพทย์ -->
              <div class="col-6 col-md-4 col-lg-3" v-if="hasPermission(['backoffice_staff_all'])">
                <a
                  href="http://192.168.9.83:8602/"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="text-decoration-none d-block h-100"
                >
                  <div
                    class="nav-card h-100 bg-gradient-purple text-white rounded-4 shadow-sm p-4 position-relative overflow-hidden cursor-pointer group"
                  >
                    <div
                      class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                    ></div>

                    <div class="position-relative z-1 d-flex flex-column h-100">
                      <div
                        class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                      >
                        <i class="bi bi-box-seam fs-4"></i>
                      </div>

                      <h6 class="fw-bold text-white mb-1 text-truncate" title="เบิกวัสดุการแพทย์">
                        เบิกวัสดุการแพทย์
                      </h6>

                      <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                        ระบบเบิกจ่ายวัสดุการแพทย์
                      </p>

                      <div
                        class="d-flex align-items-center text-white fw-bold small mt-auto"
                        style="font-size: 0.75rem"
                      >
                        เข้าใช้งาน
                        <i
                          class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                        ></i>
                      </div>
                    </div>
                  </div>
                </a>
              </div>

              <!-- Revenue Result Reporting (Staff) -->
              <div
                class="col-6 col-md-4 col-lg-3"
                v-if="hasPermission(['menu_revenue_report', 'backoffice_staff_all'])"
              >
                <div
                  class="nav-card h-100 bg-gradient-orange text-white rounded-4 shadow-sm p-4 position-relative overflow-hidden cursor-pointer group"
                  @click="goToRevenueResult"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="รายงานผลจัดเก็บรายได้">
                      รายงานผลจัดเก็บ
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      ดูภาพรวมและส่งยอดรายได้
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Project Management -->
              <div class="col-6 col-md-4 col-lg-3" v-if="hasPermission('menu_projects')">
                <div
                  class="nav-card h-100 bg-gradient-purple text-white rounded-4 shadow-sm p-4 position-relative overflow-hidden cursor-pointer group"
                  @click="$router.push('/projects')"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-kanban fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="ระบบงานโครงการ">
                      โครงการ
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      ติดตามความคืบหน้าโครงการ
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            </div>
          </template>

          <!-- Category: ห้องคลอด (LR) -->
          <template v-if="showLrCategory">
            <div class="menu-category-section" data-cat="lr">
            <h6 class="fw-bold text-secondary mb-3 mt-4 border-bottom pb-2">
              <i class="bi bi-heart-pulse-fill me-2 text-danger"></i>ห้องคลอด (LR)
            </h6>
            <div class="row g-3">
              <!-- LR Medical Equipment Checklist -->
              <div
                class="col-6 col-md-4 col-lg-3"
                v-if="hasPermission(['menu_lr_equipment'])"
              >
                <div
                  class="nav-card h-100 bg-white rounded-4 shadow-sm p-4 position-relative overflow-hidden cursor-pointer group border border-danger-subtle"
                  @click="$router.push('/lr-equipment-check')"
                >
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-danger-subtle text-danger rounded-3 mb-2 d-inline-flex align-items-center justify-content-center"
                    >
                      <i class="bi bi-heart-pulse-fill fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-dark mb-1 text-truncate" title="เช็กอุปกรณ์ห้องคลอด (LR)">
                      เช็กอุปกรณ์ห้องคลอด (LR)
                    </h6>
                    <p class="text-muted small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      ตรวจเช็กเครื่องมือแพทย์รายเวร & รายงาน HA
                    </p>
                    <div
                      class="d-flex align-items-center text-danger fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Medication Error Recording Form -->
              <div
                class="col-6 col-md-4 col-lg-3"
                v-if="hasPermission(['menu_med_error'])"
              >
                <div
                  class="nav-card h-100 bg-white rounded-4 shadow-sm p-4 position-relative overflow-hidden cursor-pointer group border border-warning-subtle"
                  @click="$router.push('/medication-error')"
                >
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-warning-subtle text-warning-emphasis rounded-3 mb-2 d-inline-flex align-items-center justify-content-center"
                    >
                      <i class="bi bi-capsule-pill fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-dark mb-1 text-truncate" title="ความคลาดเคลื่อนทางยา (ME)">
                      ความคลาดเคลื่อนทางยา (ME)
                    </h6>
                    <p class="text-muted small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      แบบฟอร์มบันทึกความคลาดเคลื่อนทางยา (A–I)
                    </p>
                    <div
                      class="d-flex align-items-center text-warning-emphasis fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- LR Risk Checklist (FM-LR-133) -->
              <div
                class="col-6 col-md-4 col-lg-3"
                v-if="hasPermission(['menu_lr_risk'])"
              >
                <div
                  class="nav-card h-100 bg-white rounded-4 shadow-sm p-4 position-relative overflow-hidden cursor-pointer group border border-info-subtle"
                  @click="$router.push('/lr-risk-checklist')"
                >
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-info-subtle text-info-emphasis rounded-3 mb-2 d-inline-flex align-items-center justify-content-center"
                    >
                      <i class="bi bi-shield-check fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-dark mb-1 text-truncate" title="ตรวจสอบความเสี่ยงห้องคลอด (LR)">
                      ความเสี่ยงห้องคลอด (LR)
                    </h6>
                    <p class="text-muted small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      รายการตรวจสอบความเสี่ยงรายเวร (FM-LR-133)
                    </p>
                    <div
                      class="d-flex align-items-center text-info-emphasis fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- OK Emergency Table -->
              <div
                class="col-6 col-md-4 col-lg-3"
                v-if="hasPermission(['menu_ok_emergency'])"
              >
                <div
                  class="nav-card h-100 bg-white rounded-4 shadow-sm p-4 position-relative overflow-hidden cursor-pointer group border border-success-subtle"
                  @click="$router.push('/ok-emergency')"
                >
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-success-subtle text-success rounded-3 mb-2 d-inline-flex align-items-center justify-content-center"
                    >
                      <i class="bi bi-bag-plus-fill fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-dark mb-1 text-truncate" title="ตาราง OK Emergency">
                      ตาราง OK Emergency
                    </h6>
                    <p class="text-muted small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      เช็กยาและอุปกรณ์ฉุกเฉินรายเวร (40 รายการ)
                    </p>
                    <div
                      class="d-flex align-items-center text-success fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            </div>
          </template>

          <!-- Category Inventory System (Phase 1-3) -->
          <template v-if="hasInventoryCategoryAccess">
            <div class="menu-category-section" data-cat="inventory">
            <h6 class="fw-bold text-secondary mb-3 mt-4 border-bottom pb-2">
              <i class="bi bi-box-seam me-2 text-primary"></i>ระบบคลังวัสดุรวมศูนย์ (Inventory
              System)
            </h6>
            <div class="row g-3 mb-4">
              <!-- Main Inventory Dashboard -->
              <div class="col-6 col-md-4 col-lg-3">
                <div
                  class="nav-card h-100 bg-gradient-blue text-white rounded-4 shadow-sm p-3 position-relative overflow-hidden cursor-pointer group"
                  @click="openWarehouseSelectModal"
                >
                  <span v-if="menuBadges.inventory_manage > 0" class="menu-live-badge">
                    ใบเบิกใหม่ {{ menuBadges.inventory_manage }}
                  </span>
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-box-seam fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="ระบบคลังวัสดุ">
                      จัดการคลังวัสดุ (สำหรับผู้ดูแลคลัง)
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      รับ-จ่าย, เช็คสต๊อก, Master Data
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            </div>
          </template>

          <template v-if="hasGMAccess">
            <div class="menu-category-section" data-cat="gm">
            <h6 class="fw-bold text-secondary mb-3 mt-4 border-bottom pb-2">
              <i class="bi bi-graph-up me-2 text-primary"></i>งานบริหาร
            </h6>
            <div class="row g-3 mb-4">
              <!-- Procurement Tracking -->
              <div class="col-6 col-md-4 col-lg-3" v-if="hasPermission('menu_procurement')">
                <div
                  class="nav-card h-100 bg-gradient-blue text-white rounded-4 shadow-sm p-3 position-relative overflow-hidden cursor-pointer group"
                  @click="goToProcurement"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-cart-check fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="ระบบจัดซื้อ-จัดจ้าง">
                      ระบบจัดซื้อ-จัดจ้าง
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      ติดตามการส่งเอกสารเบิกจ่าย
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            </div>
          </template>

          <!-- Category 2: รายงานและสถิติ (Reports & Analytics) -->
          <template v-if="isItAdmin">
            <div class="menu-category-section" data-cat="it">
            <h6 class="fw-bold text-secondary mb-3 mt-4 border-bottom pb-2">
              <i class="bi bi-graph-up me-2 text-primary"></i>งานบริการ IT และทรัพย์สิน
            </h6>
            <div class="row g-3 mb-4">
              <!-- Asset Management -->
              <div class="col-6 col-md-4 col-lg-3" v-if="hasPermission('menu_it_asset')">
                <div
                  class="nav-card h-100 bg-gradient-cyan text-white rounded-4 shadow-sm p-3 position-relative overflow-hidden cursor-pointer group"
                  @click="goToAssetManagement"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-pc-display fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="ระบบครุภัณฑ์คอมฯ">
                      ระบบครุภัณฑ์คอมฯ
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      ทะเบียนและประวัติซ่อม
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Printer Dashboard -->
              <div class="col-6 col-md-4 col-lg-3" v-if="hasPermission('menu_it_asset')">
                <div
                  class="nav-card h-100 bg-gradient-orange text-white rounded-4 shadow-sm p-3 position-relative overflow-hidden cursor-pointer group"
                  @click="goToPrinterDashboard"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-printer fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="ประวัติเครื่องปริ้น">
                      ประวัติปริ้นเตอร์
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      สถานะและยอดการปริ้น
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Software Registration -->
              <div class="col-6 col-md-4 col-lg-3" v-if="hasPermission('menu_software')">
                <div
                  class="nav-card h-100 bg-gradient-blue text-white rounded-4 shadow-sm p-3 position-relative overflow-hidden cursor-pointer group"
                  @click="goToSoftwareManagement"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-disc fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="ทะเบียนซอฟต์แวร์">
                      ทะเบียนซอฟต์แวร์
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      จัดการ License, วันหมดอายุ
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- IP Address Registry -->
              <div class="col-6 col-md-4 col-lg-3" v-if="hasPermission('menu_ip_address')">
                <div
                  class="nav-card h-100 bg-gradient-indigo text-white rounded-4 shadow-sm p-3 position-relative overflow-hidden cursor-pointer group"
                  @click="goToIpAddress"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-router-fill fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="ทะเบียน IP Address">
                      ทะเบียน IP Address
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      จัดการ IP เครื่องคอมพิวเตอร์
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Server Registry -->
              <div class="col-6 col-md-4 col-lg-3" v-if="hasPermission('menu_server')">
                <div
                  class="nav-card h-100 bg-gradient-indigo text-white rounded-4 shadow-sm p-3 position-relative overflow-hidden cursor-pointer group"
                  @click="goToServerList"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-server fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="ทะเบียน Server">
                      ทะเบียน Server
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      ดูและจัดการข้อมูลสเปคเครื่องเซิร์ฟเวอร์
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            </div>
          </template>

          <!-- Category 3: การจัดการองค์กร (Management & Admin) -->
          <template v-if="isAdmin">
            <div class="menu-category-section" data-cat="admin">
            <h6 class="fw-bold text-secondary mb-3 mt-4 border-bottom pb-2">
              <i class="bi bi-gear-fill me-2 text-primary"></i>สำหรับ Admin
            </h6>
            <div class="row g-3">
              <!-- KPI Dashboard -->
              <div class="col-6 col-md-4 col-lg-3" v-if="hasPermission('menu_kpi_admin')">
                <div
                  class="nav-card h-100 bg-gradient-indigo text-white rounded-4 shadow-sm p-3 position-relative overflow-hidden cursor-pointer group"
                  @click="goToKpiDashboard"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-speedometer2 fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="ระบบ KPI (Admin)">
                      ระบบ KPI (Admin)
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      จัดการตัวชี้วัด, ลงผลงาน
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- QI Committees -->
              <div class="col-6 col-md-4 col-lg-3" v-if="hasPermission('menu_ha') || isAdmin">
                <div
                  class="nav-card h-100 bg-gradient-teal text-white rounded-4 shadow-sm p-3 position-relative overflow-hidden cursor-pointer group"
                  @click="goToQiCommittees"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-people-fill fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="คณะกรรมการ HA">
                      คณะกรรมการ HA
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      จัดการรายชื่อทีมพัฒนาคุณภาพ
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>
              <!-- IT Manager Schedule -->
              <div class="col-6 col-md-4 col-lg-3" v-if="hasPermission('menu_it_schedule')">
                <div
                  class="nav-card h-100 bg-gradient-purple text-white rounded-4 shadow-sm p-3 position-relative overflow-hidden cursor-pointer group"
                  @click="goToManagerSchedule"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-calendar-check-fill fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="จัดตารางเวร IT">
                      จัดตารางเวร IT
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      สำหรับกลุ่มงานดิจิทัลฯ
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Communication Channels Registry -->
              <div class="col-6 col-md-4 col-lg-3" v-if="hasPermission('menu_communication')">
                <div
                  class="nav-card h-100 bg-gradient-pink text-white rounded-4 shadow-sm p-3 position-relative overflow-hidden cursor-pointer group"
                  @click="goToCommunicationManagement"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-broadcast fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="ทะเบียนช่องทางสื่อสาร">
                      ช่องทางสื่อสาร
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      ระบบติดตามและจัดการ
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Admin Docs Center -->
              <div class="col-6 col-md-4 col-lg-3" v-if="hasPermission('menu_doc_center')">
                <div
                  class="nav-card h-100 bg-gradient-blue text-white rounded-4 shadow-sm p-3 position-relative overflow-hidden cursor-pointer group"
                  @click="goToAdminDocuments"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-folder-fill fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="ศูนย์จัดการเอกสาร">
                      ศูนย์จัดการเอกสาร
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      จัดการไฟล์เอกสารระบบ
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>

              <!-- User Manager -->
              <div class="col-6 col-md-4 col-lg-3" v-if="hasPermission('menu_user_manager')">
                <div
                  class="nav-card h-100 bg-gradient-indigo text-white rounded-4 shadow-sm p-3 position-relative overflow-hidden cursor-pointer group"
                  @click="goToUserManager"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-person-lines-fill fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="จัดการสิทธิ์ผู้ใช้งาน">
                      สิทธิ์ผู้ใช้งาน
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      กำหนดสิทธิ์ระดับผู้ใช้
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>
              <!-- สถาปัตยกรรมระบบ (Archify) -->
              <div class="col-6 col-md-4 col-lg-3" v-if="hasPermission('administrator')">
                <div
                  class="nav-card h-100 bg-gradient-cyan text-white rounded-4 shadow-sm p-3 position-relative overflow-hidden cursor-pointer group"
                  @click="$router.push('/architecture')"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-diagram-3-fill fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="สถาปัตยกรรมระบบ">
                      สถาปัตยกรรมระบบ
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      แผนภาพโครงสร้างทั้งระบบ (Archify)
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>
              <!-- ตั้งค่าคีย์ MOPH Notify (Admin Only) -->
              <div class="col-6 col-md-4 col-lg-3" v-if="hasPermission('administrator')">
                <div
                  class="nav-card h-100 bg-gradient-green text-white rounded-4 shadow-sm p-3 position-relative overflow-hidden cursor-pointer group"
                  @click="$router.push('/moph-notify-settings')"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-key-fill fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="ตั้งค่าคีย์ MOPH Notify">
                      ตั้งค่าคีย์ MOPH Notify
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      จัดการ Key แจ้งเตือน LINE ในฐานข้อมูล
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>
              <!-- ตั้งค่าภาพหน้าแรก (Admin Only) -->
              <div class="col-6 col-md-4 col-lg-3" v-if="hasPermission('administrator') || isAdmin">
                <div
                  class="nav-card h-100 bg-gradient-purple text-white rounded-4 shadow-sm p-3 position-relative overflow-hidden cursor-pointer group"
                  @click="$router.push('/home-banner-settings')"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-images fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="ตั้งค่าภาพหน้าแรก">
                      ตั้งค่าภาพหน้าแรก
                    </h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      จัดการภาพสไลด์แบนเนอร์หน้าแรก
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>
              <!-- Git Sync -->
              <div class="col-6 col-md-4 col-lg-3" v-if="userProfile?.username === 'suriya'">
                <div
                  class="nav-card h-100 bg-gradient-dark text-white rounded-4 shadow-sm p-3 position-relative overflow-hidden cursor-pointer group"
                  @click="$router.push('/git-sync')"
                >
                  <div
                    class="card-bg-decoration bg-white opacity-10 group-hover-opacity-20 transition-all"
                  ></div>
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-white bg-opacity-25 text-white rounded-3 mb-2 d-inline-flex align-items-center justify-content-center backdrop-blur"
                    >
                      <i class="bi bi-github fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-white mb-1 text-truncate" title="Git Sync">Git Sync</h6>
                    <p class="text-white-50 small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      จัดการอัพโหลดโค้ด
                    </p>
                    <div
                      class="d-flex align-items-center text-white fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i
                        class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"
                      ></i>
                    </div>
                  </div>
                </div>
              </div>
              <!-- Central Audit Logs (Suriya Only) -->
              <div class="col-6 col-md-4 col-lg-3" v-if="userProfile?.username === 'suriya'">
                <div
                  class="nav-card h-100 bg-white rounded-4 shadow-sm p-3 position-relative overflow-hidden cursor-pointer group border border-primary-subtle"
                  @click="$router.push('/audit-logs')"
                >
                  <div class="position-relative z-1 d-flex flex-column h-100">
                    <div
                      class="icon-box-small bg-primary-subtle text-primary rounded-3 mb-2 d-inline-flex align-items-center justify-content-center"
                    >
                      <i class="bi bi-shield-lock-fill fs-4"></i>
                    </div>
                    <h6 class="fw-bold text-dark mb-1 text-truncate" title="Audit Logs (90 วัน)">Audit Logs (90 วัน)</h6>
                    <p class="text-muted small mb-2 flex-grow-1" style="font-size: 0.75rem">
                      ตรวจสอบประวัติการใช้งานระบบ
                    </p>
                    <div
                      class="d-flex align-items-center text-primary fw-bold small mt-auto"
                      style="font-size: 0.75rem"
                    >
                      เข้าใช้งาน
                      <i class="bi bi-arrow-right ms-1 transition-transform group-hover-translate-x"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            </div>
          </template>

          <div
            v-if="(menuSearch.trim() !== '' || activeCategory !== 'all') && visibleMenuCount === 0"
            class="text-center py-5 bg-white rounded-4 shadow-sm border my-3"
          >
            <i class="bi bi-search fs-1 text-muted opacity-50 d-block mb-2"></i>
            <h6 class="fw-bold text-dark mb-1">
              ไม่พบเมนูที่ตรงกับเงื่อนไข{{ menuSearch.trim() ? ` "${menuSearch}"` : '' }}
            </h6>
            <p class="text-muted small mb-3">ลองใช้คำค้นหาอื่น หรือเลือกแสดงทุกหมวดหมู่</p>
            <button
              type="button"
              class="btn btn-sm btn-outline-primary rounded-pill px-3"
              @click="resetMenuFilters"
            >
              แสดงเมนูทั้งหมด
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- ======================================================= -->
    <!-- WAREHOUSE SELECTION MODAL (ตามสิทธิ์ผู้ใช้งาน)         -->
    <!-- ======================================================= -->
    <div v-if="showWarehouseModal" class="modal-backdrop fade show" style="backdrop-filter: blur(8px); background-color: rgba(15, 23, 42, 0.65); z-index: 1055;"></div>
    <div v-if="showWarehouseModal" class="modal fade show d-block" tabindex="-1" style="z-index: 1056;" @click.self="showWarehouseModal = false">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden animate-fade-in-up">
          
          <!-- Modal Header -->
          <div
            class="modal-header border-0 p-4 text-white position-relative"
            :style="
              warehouseModalMode === 'requisition'
                ? 'background: linear-gradient(135deg, #6d28d9 0%, #7c3aed 55%, #4f46e5 100%);'
                : 'background: linear-gradient(135deg, #5b21b6 0%, #4338ca 100%);'
            "
          >
            <div class="d-flex align-items-center gap-3">
              <div class="rounded-3 p-3 bg-white bg-opacity-25 d-flex align-items-center justify-content-center shadow-sm backdrop-blur" style="width: 52px; height: 52px;">
                <i :class="warehouseModalMode === 'requisition' ? 'bi bi-cart-plus-fill fs-3 text-white' : 'bi bi-box-seam-fill fs-3 text-white'"></i>
              </div>
              <div>
                <h5 class="modal-title fw-bold text-white mb-1">
                  {{ warehouseModalMode === 'requisition' ? 'เลือกคลังวัสดุที่ต้องการขอเบิก' : 'เลือกคลังวัสดุที่ต้องการเข้าใช้งาน' }}
                </h5>
                <p class="text-white-50 small mb-0">
                  {{
                    warehouseModalMode === 'requisition'
                      ? 'เบิกวัสดุแบบรวมศูนย์ • เลือกคลังพัสดุที่ต้องการสร้างใบขอเบิก'
                      : 'ระบบคลังวัสดุรวมศูนย์ • เลือกระบบคลังตามสิทธิ์ที่คุณได้รับ'
                  }}
                </p>
              </div>
            </div>
            <button type="button" class="btn-close btn-close-white" @click="showWarehouseModal = false"></button>
          </div>

          <!-- Modal Body -->
          <div class="modal-body p-4 bg-light">
            
            <!-- User Info Badge & Admin Indicator -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 px-1">
              <div class="small text-secondary d-flex align-items-center gap-2">
                <i class="bi bi-person-circle fs-5 text-primary"></i>
                <span>ผู้ใช้งาน: <strong class="text-dark">{{ userProfile?.fullname || 'ผู้ใช้งาน' }}</strong></span>
                <span class="text-muted" v-if="userProfile?.department">({{ userProfile.department }})</span>
              </div>
              <div class="d-flex gap-2">
                <span v-if="isInventoryAdmin" class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill">
                  <i class="bi bi-shield-check me-1"></i> สิทธิ์ผู้ดูแลระบบ (เข้าถึงได้ทุกคลัง)
                </span>
                <span v-else-if="userWarehouses.some(w => w.access_level === 'MANAGER')" class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill">
                  <i class="bi bi-person-badge-fill me-1"></i> สิทธิ์ผู้ดูแลคลัง (สร้าง/ตั้งค่าคลังได้)
                </span>
              </div>
            </div>

            <!-- Loading State -->
            <div v-if="loadingWarehouses" class="text-center py-5">
              <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;" role="status">
                <span class="visually-hidden">Loading...</span>
              </div>
              <div class="fw-semibold text-secondary">กำลังตรวจสอบสิทธิ์การเข้าถึงคลังวัสดุ...</div>
            </div>

            <!-- Empty / No Access State -->
            <div v-else-if="userWarehouses.length === 0" class="text-center py-5 bg-white rounded-4 border p-4 shadow-xs">
              <div class="text-warning mb-3">
                <i class="bi bi-exclamation-triangle-fill" style="font-size: 3.5rem;"></i>
              </div>
              <h5 class="fw-bold text-dark mb-2">ไม่พบคลังที่คุณมีสิทธิ์เข้าใช้งาน</h5>
              <p class="text-muted small mx-auto mb-4" style="max-width: 460px;">
                บัญชีผู้ใช้งานของคุณยังไม่ได้รับการกำหนดสิทธิ์ในการเข้าถึงคลังวัสดุใดๆ 
                กรุณาติดต่อผู้ดูแลระบบ (Admin) หรือหัวหน้างานเพื่อมอบหมายสิทธิ์การใช้งานคลังพัสดุ
              </p>
              <button class="btn btn-outline-secondary rounded-pill px-4" @click="showWarehouseModal = false">
                <i class="bi bi-x-lg me-1"></i> ปิดหน้าต่าง
              </button>
            </div>

            <!-- Warehouses List -->
            <div v-else class="row g-3">
              
              <!-- Option for Admin: All Warehouses -->
              <div class="col-12" v-if="warehouseModalMode === 'manage' && isInventoryAdmin">
                <div 
                  class="warehouse-card p-3 rounded-4 bg-white border border-2 border-primary-subtle shadow-sm cursor-pointer position-relative d-flex align-items-center justify-content-between transition-all"
                  @click="selectWarehouseAndEnter(null)"
                >
                  <div class="d-flex align-items-center gap-3">
                    <div class="wh-icon-box bg-primary text-white rounded-3 d-flex align-items-center justify-content-center shadow-xs">
                      <i class="bi bi-grid-fill fs-4"></i>
                    </div>
                    <div>
                      <div class="d-flex align-items-center gap-2">
                        <h6 class="fw-bold text-dark mb-0">ภาพรวมทุกคลัง (All Warehouses)</h6>
                        <span class="badge bg-primary text-white rounded-pill px-2">Admin View</span>
                      </div>
                      <small class="text-muted">ดูยอดสต็อก การรับ-จ่าย และรายงานรวมของทุกคลังในระบบ</small>
                    </div>
                  </div>
                  <div class="d-flex align-items-center gap-2 text-primary fw-semibold small pe-2">
                    <span>เข้าสู่ภาพรวม</span>
                    <i class="bi bi-arrow-right-circle-fill fs-5"></i>
                  </div>
                </div>
              </div>

              <!-- Available Warehouses -->
              <div 
                v-for="wh in userWarehouses" 
                :key="wh.id" 
                class="col-12 col-md-6"
              >
                <div 
                  class="warehouse-card p-3 rounded-4 bg-white border shadow-sm cursor-pointer position-relative h-100 d-flex flex-column justify-content-between transition-all"
                  @click="selectWarehouseAndEnter(wh)"
                >
                  <div class="d-flex align-items-start gap-3 mb-3">
                    <div
                      class="wh-icon-box text-white rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 shadow-xs"
                      :class="warehouseModalMode === 'requisition' ? 'bg-gradient-purple' : 'bg-gradient-blue'"
                    >
                      <span class="fw-bold fs-5">{{ wh.code }}</span>
                    </div>
                    <div class="flex-grow-1 overflow-hidden">
                      <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
                        <span class="badge bg-light text-secondary border small">รหัส: {{ wh.code }}</span>
                        <span
                          v-if="warehouseModalMode === 'requisition'"
                          class="badge rounded-pill"
                          style="background-color: #f5f3ff; color: #6d28d9; border: 1px solid #ddd6fe;"
                        >
                          <i class="bi bi-cart-plus-fill me-1"></i> เปิดให้ขอเบิก
                        </span>
                        <span 
                          v-else-if="wh.access_level === 'MANAGER'" 
                          class="badge bg-success-subtle text-success border border-success-subtle rounded-pill"
                        >
                          <i class="bi bi-person-badge-fill me-1"></i> ผู้ดูแลคลัง
                        </span>
                        <span 
                          v-else-if="wh.access_level === 'STAFF'" 
                          class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill"
                        >
                          <i class="bi bi-person-fill me-1"></i> เจ้าหน้าที่
                        </span>
                        <span 
                          v-else-if="wh.access_level === 'ADMIN'" 
                          class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill"
                        >
                          <i class="bi bi-shield-check me-1"></i> ผู้ดูแลระบบ
                        </span>
                      </div>
                      <h6 class="fw-bold text-dark mb-1 text-truncate" :title="wh.name">{{ wh.name }}</h6>
                      <small class="text-muted d-block">
                        {{ warehouseModalMode === 'requisition' ? 'คลิกเพื่อสร้างใบขอเบิกวัสดุจากคลังนี้' : 'คลิกเพื่อเข้าจัดการสต็อก รับ-จ่าย' }}
                      </small>
                    </div>
                  </div>

                  <div
                    class="pt-2 border-top d-flex align-items-center justify-content-between fw-semibold small"
                    :class="warehouseModalMode === 'requisition' ? '' : 'text-primary'"
                    :style="warehouseModalMode === 'requisition' ? 'color: #6d28d9;' : ''"
                  >
                    <span>{{ warehouseModalMode === 'requisition' ? 'ขอเบิกวัสดุจากคลังนี้' : 'เข้าสู่คลังนี้' }}</span>
                    <i class="bi bi-arrow-right"></i>
                  </div>
                </div>
              </div>

            </div>

          </div>

          <!-- Modal Footer -->
          <div class="modal-footer border-0 bg-white px-4 py-3 d-flex justify-content-between flex-wrap gap-2">
            <small class="text-muted">
              <i class="bi bi-info-circle me-1"></i> สามารถสลับคลังได้อีกครั้งภายในหน้าระบบคลัง
            </small>
            <div class="d-flex gap-2">
              <button 
                v-if="warehouseModalMode === 'manage' && (isInventoryAdmin || userWarehouses.some(w => w.access_level === 'MANAGER'))"
                type="button" 
                class="btn btn-outline-primary rounded-pill px-3 fw-bold small"
                @click="goToSettingsDirectly"
              >
                <i class="bi bi-gear-fill me-1"></i> ตั้งค่าระบบคลัง / สร้างคลังใหม่
              </button>
              <button type="button" class="btn btn-secondary rounded-pill px-4" @click="showWarehouseModal = false">
                ยกเลิก
              </button>
            </div>
          </div>

        </div>
      </div>
    </div>

    <!-- Department Schedule Selection Modal -->
    <div v-if="showDeptScheduleModal" class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px);">
      <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl animate-fade-in-up" style="max-width: 1180px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
          <div class="modal-header border-0 text-white p-4 bg-gradient-purple">
            <div class="d-flex align-items-center gap-3">
              <div class="bg-white bg-opacity-25 rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                <i class="bi bi-calendar2-week-fill fs-4"></i>
              </div>
              <div>
                <h5 class="modal-title fw-bold mb-0">เลือกกลุ่มงานที่ต้องการดู / จัดการตารางเวร</h5>
                <small class="text-white-50">เลือกกลุ่มงานของคุณ หรือกลุ่มงานที่ได้รับสิทธิ์เข้าถึง</small>
              </div>
            </div>
            <button type="button" class="btn-close btn-close-white" @click="showDeptScheduleModal = false"></button>
          </div>

          <div class="modal-body p-4 bg-light">
            <div v-if="loadingDeptGroups" class="text-center py-5">
              <div class="spinner-border text-primary mb-2" role="status"></div>
              <p class="text-muted small mb-0">กำลังตรวจสอบตารางเวรกลุ่มงาน...</p>
            </div>

            <div v-else-if="deptScheduleGroups.length === 0" class="text-center py-5">
              <i class="bi bi-calendar-x fs-1 text-muted d-block mb-2"></i>
              <h6 class="fw-bold text-dark">ยังไม่มีตารางเวรกลุ่มงานที่คุณเข้าถึงได้</h6>
              <p class="text-muted small mb-0">
                {{ hasPermission(['administrator']) ? 'กดปุ่ม "สร้างตารางเวรกลุ่มงานใหม่" ด้านล่างเพื่อเริ่มต้น' : 'ยังไม่มีการสร้างตารางเวรสำหรับกลุ่มงานของคุณ' }}
              </p>
            </div>

            <div v-else>
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <small class="text-muted fw-semibold">
                  <i class="bi bi-check-circle-fill text-success me-1"></i>
                  กลุ่มงานที่สร้างตารางเวรแล้ว: <strong class="text-dark">{{ deptScheduleGroups.length }}</strong> กลุ่มงาน
                </small>
                <div class="position-relative" style="min-width: 240px;">
                  <i class="bi bi-search position-absolute text-muted small" style="left: 12px; top: 50%; transform: translateY(-50%);"></i>
                  <input
                    type="text"
                    class="form-control form-control-sm rounded-pill ps-4 pe-4 bg-white"
                    v-model="deptScheduleSearch"
                    placeholder="ค้นหาชื่อตารางเวร / กลุ่มงาน..."
                  />
                  <button
                    v-if="deptScheduleSearch"
                    type="button"
                    class="btn btn-link btn-sm p-0 text-muted position-absolute"
                    style="right: 10px; top: 50%; transform: translateY(-50%);"
                    @click="deptScheduleSearch = ''"
                  >
                    <i class="bi bi-x-circle-fill"></i>
                  </button>
                </div>
              </div>

              <div v-if="filteredDeptScheduleGroups.length === 0" class="text-center py-4 bg-white rounded-4 border text-muted small">
                ไม่พบตารางเวรที่ตรงกับคำค้นหา "{{ deptScheduleSearch }}"
              </div>

              <div v-else class="bg-white rounded-4 border shadow-sm overflow-hidden">
                <div
                  v-for="(g, idx) in filteredDeptScheduleGroups"
                  :key="g.id"
                  class="dept-schedule-list-row p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 cursor-pointer"
                  :class="{ 'border-bottom': idx < filteredDeptScheduleGroups.length - 1 }"
                  @click="selectDeptScheduleAndEnter(g)"
                >
                  <div class="d-flex align-items-start align-items-md-center gap-3 flex-grow-1" style="min-width: 0;">
                    <div class="bg-gradient-purple text-white rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 shadow-xs" style="width: 40px; height: 40px;">
                      <i class="bi bi-calendar2-week-fill"></i>
                    </div>
                    <div class="flex-grow-1" style="min-width: 0;">
                      <div class="fw-bold text-dark mb-1" style="line-height: 1.35;">{{ g.title }}</div>
                      <div class="small text-muted d-flex flex-wrap align-items-center gap-2">
                        <span><i class="bi bi-building me-1"></i>{{ g.department_name }}</span>
                      </div>
                    </div>
                  </div>

                  <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0 ps-5 ps-md-0">
                    <span class="badge bg-light text-secondary border rounded-pill px-2 py-1">
                      <i class="bi bi-people me-1"></i>{{ g.member_count || 0 }} คน
                    </span>
                    <span v-if="g.access_level === 'ADMIN'" class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1">
                      <i class="bi bi-shield-check me-1"></i>ผู้ดูแลกลุ่มงาน
                    </span>
                    <span v-else-if="g.access_level === 'STAFF'" class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">
                      <i class="bi bi-pencil-square me-1"></i>ผู้จัดเวร
                    </span>
                    <span v-else class="badge bg-light text-secondary border rounded-pill px-2 py-1">
                      <i class="bi bi-eye me-1"></i>ดูอย่างเดียว
                    </span>
                    <span class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold dept-enter-btn">
                      {{ g.access_level === 'VIEWER' ? 'เปิดดู' : 'เข้าจัดการ' }}
                      <i class="bi bi-arrow-right ms-1"></i>
                    </span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="modal-footer border-0 bg-white px-4 py-3 d-flex justify-content-between flex-wrap gap-2">
            <small class="text-muted">
              <i class="bi bi-info-circle me-1"></i> ผู้จัดเวรต้องได้รับสิทธิ์จากผู้ดูแลระบบก่อนจึงจะแก้ไขได้
            </small>
            <div class="d-flex gap-2">
              <button
                v-if="hasPermission(['administrator'])"
                type="button"
                class="btn btn-outline-primary rounded-pill px-3 fw-bold small"
                @click="goToCreateDeptSchedule"
              >
                <i class="bi bi-plus-circle me-1"></i> สร้างตารางเวรกลุ่มงานใหม่
              </button>
              <button type="button" class="btn btn-secondary rounded-pill px-4" @click="showDeptScheduleModal = false">
                ยกเลิก
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Custom Cloud-Wave Dialog Modal (Logout Confirm / Report Choice / Access Warning) -->
    <transition name="cw-modal-pop">
      <div
        v-if="dialogModal.open"
        class="cw-dialog-backdrop d-flex align-items-center justify-content-center p-3"
        @click.self="onDialogBackdropClick"
      >
        <div
          class="cw-dialog-card position-relative overflow-hidden"
          role="dialog"
          aria-modal="true"
        >
          <!-- Purple Sky Header with Cloud Wave Bottom -->
          <div class="cw-dialog-header position-relative">
            <div class="cw-dialog-glow" aria-hidden="true"></div>
            <button
              v-if="!dialogModal.autoClose && !dialogModal.loading"
              type="button"
              class="btn-cw-close"
              @click="dismissDialog"
              aria-label="ปิดหน้าต่าง"
            >
              <i class="bi bi-x-lg"></i>
            </button>

            <svg
              class="cw-cloud-wave"
              viewBox="0 0 500 95"
              preserveAspectRatio="none"
              aria-hidden="true"
            >
              <path
                fill="#ffffff"
                d="M0,62 C38,36 88,38 122,64 C158,30 222,26 262,58 C302,28 368,30 404,62 C436,42 472,42 500,58 L500,95 L0,95 Z"
              />
            </svg>

            <!-- Floating Crest Icon Badge -->
            <div
              class="cw-floating-icon"
              :class="{
                'is-danger': dialogModal.variant === 'danger',
                'is-success': dialogModal.variant === 'success',
                'is-warning': dialogModal.variant === 'warning',
                'is-purple': dialogModal.variant === 'purple'
              }"
            >
              <i class="bi" :class="dialogModal.icon"></i>
            </div>
          </div>

          <!-- Modal Body -->
          <div class="px-4 pb-4 pt-2 text-center">
            <h4
              class="cw-dialog-title mb-2"
              :class="{
                'text-cw-danger': dialogModal.variant === 'danger',
                'text-cw-success': dialogModal.variant === 'success',
                'text-cw-warning': dialogModal.variant === 'warning'
              }"
            >
              {{ dialogModal.title }}
            </h4>
            <p v-if="dialogModal.message" class="cw-dialog-subtitle mb-4">
              {{ dialogModal.message }}
            </p>

            <!-- Auto-close Progress Bar (e.g. Logged out successfully) -->
            <div v-if="dialogModal.autoClose" class="cw-progress-track mx-auto mb-1">
              <div class="cw-progress-bar"></div>
            </div>

            <!-- Action Pill Buttons -->
            <div v-else class="d-flex justify-content-center flex-wrap gap-2 mt-2">
              <button
                v-if="dialogModal.cancelText"
                type="button"
                class="btn-cw-cancel"
                :disabled="dialogModal.loading"
                @click="cancelDialog"
              >
                {{ dialogModal.cancelText }}
              </button>
              <button
                type="button"
                class="btn-cw-confirm"
                :class="{ 'is-danger': dialogModal.variant === 'danger' }"
                :disabled="dialogModal.loading"
                @click="confirmDialog"
              >
                <span v-if="dialogModal.loading" class="spinner-border spinner-border-sm me-2"></span>
                <i v-else-if="dialogModal.confirmIcon" :class="dialogModal.confirmIcon" class="me-1"></i>
                {{ dialogModal.loading ? 'กำลังดำเนินการ...' : dialogModal.confirmText }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>

<script>
import axios from 'axios';

export default {
  // ... (rest of script remains the same)
  name: 'HomeBackofiice',
  data() {
    return {
      loadingProfile: true,
      userProfile: {
        fullname: '',
        department: '',
        image: ''
      },
      showWarehouseModal: false,
      warehouseModalMode: 'manage',
      loadingWarehouses: false,
      userWarehouses: [],
      hasWarehouseAccess: false,
      hasDeptScheduleAccess: false,
      showDeptScheduleModal: false,
      loadingDeptGroups: false,
      deptScheduleGroups: [],
      deptScheduleSearch: '',
      menuSearch: '',
      activeCategory: 'all',
      visibleMenuCount: -1,
      pinnedMenuKeys: [],
      availableMenus: [],
      menuBadges: {
        general_repair: 0,
        computer_repair: 0,
        inventory_manage: 0,
        inventory_my_req: 0
      },
      dialogModal: {
        open: false,
        variant: 'purple',
        icon: 'bi-question-lg',
        title: '',
        message: '',
        confirmText: 'ตกลง',
        confirmIcon: '',
        cancelText: '',
        loading: false,
        autoClose: false,
        onConfirm: null,
        onCancel: null
      }
    };
  },
  computed: {
    filteredDeptScheduleGroups() {
      const q = (this.deptScheduleSearch || '').trim().toLowerCase();
      if (!q) return this.deptScheduleGroups;
      return this.deptScheduleGroups.filter(
        (g) =>
          String(g.title || '').toLowerCase().includes(q) ||
          String(g.department_name || '').toLowerCase().includes(q)
      );
    },
    showStaffCategory() {
      return (
        Boolean(this.userProfile?.fullname) ||
        this.hasWarehouseAccess ||
        this.hasDeptScheduleAccess ||
        this.isInventoryAdmin ||
        this.hasPermission([
          'menu_time_in_out',
          'menu_computer_repair',
          'menu_general_repair',
          'menu_it_material_req',
          'menu_gm_material_req',
          'menu_inventory_req',
          'menu_data_report',
          'menu_report_center',
          'menu_borrow_it',
          'menu_revenue_report',
          'menu_projects',
          'backoffice_staff_all'
        ])
      );
    },
    showLrCategory() {
      return this.hasPermission([
        'menu_lr_equipment',
        'menu_med_error',
        'menu_lr_risk',
        'menu_ok_emergency'
      ]);
    },
    hasInventoryCategoryAccess() {
      return (
        this.isInventoryAdmin ||
        this.hasPermission('menu_pharmacy_material_manage') ||
        this.hasPermission('menu_med_material_manage') ||
        this.hasPermission('menu_gm_material_manage') ||
        this.hasWarehouseAccess
      );
    },
    hasGMAccess() {
      return this.hasPermission(['menu_procurement']);
    },

    isItAdmin() {
      return this.hasPermission([
        'menu_it_asset',
        'menu_software',
        'menu_it_material_manage',
        'menu_ip_address',
        'menu_server'
      ]);
    },
    isAdmin() {
      return this.hasPermission([
        'menu_kpi_admin',
        'menu_it_schedule',
        'menu_communication',
        'menu_doc_center',
        'menu_user_manager',
        'menu_git_sync',
        'menu_ha'
      ]);
    },
    isInventoryAdmin() {
      return this.hasPermission([
        'administrator',
        'menu_inventory_admin',
        'menu_inventory_manage'
      ]);
    },
    visibleCategories() {
      const cats = [{ id: 'all', label: 'ทั้งหมด', icon: 'bi bi-grid-fill' }];
      if (this.showStaffCategory) cats.push({ id: 'staff', label: 'เจ้าหน้าที่', icon: 'bi bi-pc-display' });
      if (this.showLrCategory) cats.push({ id: 'lr', label: 'ห้องคลอด (LR)', icon: 'bi bi-heart-pulse-fill' });
      if (this.hasInventoryCategoryAccess) cats.push({ id: 'inventory', label: 'คลังวัสดุ', icon: 'bi bi-box-seam' });
      if (this.hasGMAccess) cats.push({ id: 'gm', label: 'งานบริหาร', icon: 'bi bi-graph-up' });
      if (this.isItAdmin) cats.push({ id: 'it', label: 'บริการ IT', icon: 'bi bi-hdd-network' });
      if (this.isAdmin) cats.push({ id: 'admin', label: 'สำหรับ Admin', icon: 'bi bi-gear-fill' });
      return cats;
    },
    pinnedMenuCards() {
      const map = new Map(this.availableMenus.map((m) => [m.key, m]));
      return this.pinnedMenuKeys.map((k) => map.get(k)).filter(Boolean);
    }
  },
  methods: {
    hasPermission(keys) {
      if (!this.userProfile || !this.userProfile.access_user) return false;
      const userPerms = this.userProfile.access_user.split(':');
      if (userPerms.includes('administrator')) return true;
      if (Array.isArray(keys)) {
        return keys.some((k) => userPerms.includes(k));
      }
      return userPerms.includes(keys);
    },
    getPinStorageKey() {
      const uid = this.userProfile?.id || this.userProfile?.user_id || localStorage.getItem('user_id') || 'default';
      return `hosoffice_pinned_menus_${uid}`;
    },
    loadPinnedMenus() {
      try {
        const raw = localStorage.getItem(this.getPinStorageKey());
        const parsed = JSON.parse(raw || '[]');
        this.pinnedMenuKeys = Array.isArray(parsed) ? parsed.filter(Boolean) : [];
      } catch {
        this.pinnedMenuKeys = [];
      }
    },
    savePinnedMenus() {
      try {
        localStorage.setItem(this.getPinStorageKey(), JSON.stringify(this.pinnedMenuKeys));
      } catch {
        // ignore storage quota errors
      }
    },
    togglePinMenu(key) {
      if (!key) return;
      const idx = this.pinnedMenuKeys.indexOf(key);
      if (idx >= 0) {
        this.pinnedMenuKeys.splice(idx, 1);
      } else {
        this.pinnedMenuKeys.push(key);
      }
      this.savePinnedMenus();
      this.$nextTick(() => this.syncInteractiveMenuCards());
    },
    clearAllPins() {
      this.pinnedMenuKeys = [];
      this.savePinnedMenus();
      this.$nextTick(() => this.syncInteractiveMenuCards());
    },
    triggerPinnedMenu(key) {
      const root = this.$refs.menuGrid;
      if (!root || !key) return;
      const cards = root.querySelectorAll('.menu-category-section .nav-card');
      for (const card of cards) {
        if (card.dataset.menuKey === key) {
          const parentLink = card.closest('a[href]');
          if (parentLink) {
            parentLink.click();
          } else {
            card.click();
          }
          break;
        }
      }
    },
    syncInteractiveMenuCards() {
      const root = this.$refs.menuGrid;
      if (!root) return;
      const cards = root.querySelectorAll('.menu-category-section .nav-card');
      const collected = [];
      const seenKeys = new Set();

      cards.forEach((card) => {
        const h6 = card.querySelector('h6');
        const p = card.querySelector('p');
        const iconEl = card.querySelector('.icon-box-small i, .icon-box i');
        const titleText = (h6?.textContent || '').trim();
        const keyAttr = (h6?.getAttribute('title') || titleText).trim();
        if (!keyAttr) return;

        card.dataset.menuKey = keyAttr;
        const isPinned = this.pinnedMenuKeys.includes(keyAttr);

        // Inject or update star pin button on each card
        let starBtn = card.querySelector('.pin-star-btn');
        if (!starBtn) {
          starBtn = document.createElement('button');
          starBtn.type = 'button';
          starBtn.className = 'pin-star-btn';
          starBtn.addEventListener('click', (ev) => {
            ev.preventDefault();
            ev.stopPropagation();
            this.togglePinMenu(keyAttr);
          });
          card.appendChild(starBtn);
        }
        starBtn.classList.toggle('is-pinned', isPinned);
        starBtn.title = isPinned ? 'เลิกปักหมุดเมนูนี้' : 'ปักหมุดไว้ในเมนูด่วน';
        starBtn.innerHTML = isPinned ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>';

        if (!seenKeys.has(keyAttr)) {
          seenKeys.add(keyAttr);
          const accentClasses = Array.from(card.classList).filter(
            (c) => c.startsWith('bg-gradient-') || c.startsWith('border-')
          );
          let badgeCount = 0;
          if (keyAttr.includes('แจ้งซ่อมบำรุงทั่วไป')) badgeCount = this.menuBadges.general_repair || 0;
          else if (keyAttr.includes('แจ้งซ่อมคอมพิวเตอร์')) badgeCount = this.menuBadges.computer_repair || 0;
          else if (keyAttr.includes('เบิกวัสดุแบบรวมศูนย์')) badgeCount = this.menuBadges.inventory_my_req || 0;
          else if (keyAttr.includes('ระบบคลังวัสดุ')) badgeCount = this.menuBadges.inventory_manage || 0;

          collected.push({
            key: keyAttr,
            title: titleText || keyAttr,
            subtitle: (p?.textContent || '').trim(),
            iconClass: iconEl?.className || 'bi bi-app-indicator fs-4',
            accentClass: accentClasses.join(' '),
            badgeCount
          });
        }
      });

      this.availableMenus = collected;
    },
    async fetchHomeBadges() {
      try {
        const res = await axios.get('/api-digital/home_badges.php');
        if (res.data?.status === 'success' && res.data.badges) {
          this.menuBadges = {
            ...this.menuBadges,
            ...res.data.badges
          };
          this.$nextTick(() => this.syncInteractiveMenuCards());
        }
      } catch {
        // non-blocking badge lookup
      }
    },
    clearClientSession() {
      [
        'user_token',
        'user_name',
        'user_id',
        'last_activity',
        'selected_warehouse_id',
        'selected_warehouse_code',
        'selected_warehouse_name',
        'selected_warehouse_access_level'
      ].forEach((k) => localStorage.removeItem(k));
    },
    async fetchUserProfile() {
      if (!localStorage.getItem('user_token')) {
        this.loadingProfile = false;
        this.$router.replace('/login');
        return;
      }
      this.loadingProfile = true;
      try {
        const response = await axios.get('/api-hosoffice/get_user_profile.php');
        if (response.data && response.data.status === 'success') {
          this.userProfile = response.data;
          const userId = response.data.id || response.data.user_id || '';
          if (userId) {
            localStorage.setItem('user_id', String(userId));
          }
          this.loadPinnedMenus();
          this.fetchHomeBadges();

          if (userId) {
            axios
              .get(`/api-digital/inventory/warehouses.php?user_id=${userId}&is_admin=${this.isInventoryAdmin ? 1 : 0}`)
              .then((wRes) => {
                if (wRes.data && wRes.data.status === 'success' && wRes.data.data?.length > 0) {
                  this.hasWarehouseAccess = true;
                  this.$nextTick(() => this.syncInteractiveMenuCards());
                }
              })
              .catch(() => {});
            axios
              .get(
                `/api-digital/dept_schedule/api.php?action=groups&user_id=${userId}&is_admin=${
                  this.hasPermission(['administrator']) ? 1 : 0
                }`
              )
              .then((dRes) => {
                if (dRes.data && dRes.data.status === 'success' && dRes.data.data?.length > 0) {
                  this.hasDeptScheduleAccess = true;
                  this.$nextTick(() => this.syncInteractiveMenuCards());
                }
              })
              .catch(() => {});
          }

          this.$nextTick(() => {
            this.syncInteractiveMenuCards();
            this.filterMenuCards();
          });
        } else {
          this.clearClientSession();
          this.$router.replace('/login');
        }
      } catch (error) {
        console.error('Failed to load profile', error);
        if (error?.response?.status === 401 || error?.response?.status === 403) {
          this.clearClientSession();
          this.$router.replace('/login');
        }
      } finally {
        this.loadingProfile = false;
      }
    },
    openCloudDialog(opts = {}) {
      this.dialogModal = {
        open: true,
        variant: opts.variant || 'purple',
        icon: opts.icon || 'bi-question-lg',
        title: opts.title || '',
        message: opts.message || '',
        confirmText: opts.confirmText || 'ตกลง',
        confirmIcon: opts.confirmIcon || '',
        cancelText: opts.cancelText || '',
        loading: false,
        autoClose: Boolean(opts.autoClose),
        onConfirm: typeof opts.onConfirm === 'function' ? opts.onConfirm : null,
        onCancel: typeof opts.onCancel === 'function' ? opts.onCancel : null
      };
    },
    onDialogBackdropClick() {
      if (!this.dialogModal.autoClose && !this.dialogModal.loading) {
        this.dismissDialog();
      }
    },
    dismissDialog() {
      if (this.dialogModal.loading) return;
      this.dialogModal.open = false;
    },
    cancelDialog() {
      if (this.dialogModal.loading) return;
      const cb = this.dialogModal.onCancel;
      this.dialogModal.open = false;
      if (cb) cb();
    },
    async confirmDialog() {
      if (this.dialogModal.loading) return;
      const cb = this.dialogModal.onConfirm;
      if (cb) {
        await cb();
      } else {
        this.dialogModal.open = false;
      }
    },
    goToReportCenter() {
      if (this.isAdmin) {
        this.openCloudDialog({
          variant: 'purple',
          icon: 'bi-table',
          title: 'เลือกหน้าจัดการรายงาน',
          message: 'คุณต้องการไปหน้าจัดการรายงาน (Admin) หรือดูรายงานทั่วไป?',
          confirmText: 'หน้าจัดการ (Admin)',
          confirmIcon: 'bi-gear-fill',
          cancelText: 'ดูรายงานทั่วไป',
          onConfirm: () => {
            this.dialogModal.open = false;
            this.$router.push({ path: '/report-center/admin' });
          },
          onCancel: () => {
            this.$router.push({ path: '/report-center' });
          }
        });
      } else {
        this.$router.push({ path: '/report-center' });
      }
    },
    async checkAdminAccessAndGo(path) {
      if (this.isAdmin) {
        this.$router.push({ path: path });
      } else {
        this.openCloudDialog({
          variant: 'warning',
          icon: 'bi-exclamation-triangle-fill',
          title: 'ไม่มีสิทธิ์เข้าถึง',
          message: 'คุณไม่มีสิทธิ์เข้าถึงเมนูนี้ (เฉพาะสิทธิ์ผู้ดูแลระบบ)',
          confirmText: 'ตกลง'
        });
      }
    },
    async checkITAccessAndGo(path) {
      if (this.isItAdmin || this.isAdmin) {
        this.$router.push({ path: path });
      } else {
        this.openCloudDialog({
          variant: 'warning',
          icon: 'bi-exclamation-triangle-fill',
          title: 'ไม่มีสิทธิ์เข้าถึง',
          message: 'คุณไม่มีสิทธิ์เข้าถึงเมนูนี้ (เฉพาะสิทธิ์งานบริการ IT)',
          confirmText: 'ตกลง'
        });
      }
    },
    async goToManagerSchedule() {
      await this.checkAdminAccessAndGo('/manager-schedule');
    },
    async openDeptScheduleModal() {
      this.showDeptScheduleModal = true;
      this.loadingDeptGroups = true;
      this.deptScheduleGroups = [];
      try {
        const userId = this.userProfile?.id || this.userProfile?.user_id || localStorage.getItem('user_id') || '';
        const isAdmin = this.hasPermission(['administrator']) ? 1 : 0;
        let deptId = this.userProfile?.department_sub_id || this.userProfile?.HR_DEPARTMENT_SUB_ID || '';
        if (!isAdmin && !deptId && userId) {
          const sRes = await axios.get('/api-hosoffice/get_all_staff.php').catch(() => null);
          const staffList = sRes?.data?.data || (Array.isArray(sRes?.data) ? sRes.data : []);
          const me = staffList.find(s => String(s.ID) === String(userId));
          if (me?.HR_DEPARTMENT_SUB_ID) deptId = me.HR_DEPARTMENT_SUB_ID;
        }
        const res = await axios.get('/api-digital/dept_schedule/api.php', {
          params: { action: 'groups', user_id: userId, user_department_id: deptId, is_admin: isAdmin }
        });
        if (res.data?.status === 'success') {
          this.deptScheduleGroups = res.data.data || [];
        }
      } catch (err) {
        console.error('Failed to load department schedules:', err);
      } finally {
        this.loadingDeptGroups = false;
      }
    },
    selectDeptScheduleAndEnter(group) {
      this.showDeptScheduleModal = false;
      this.$router.push({ path: '/department-schedule', query: { group_id: group.id } });
    },
    goToCreateDeptSchedule() {
      this.showDeptScheduleModal = false;
      this.$router.push({ path: '/department-schedule', query: { create: '1' } });
    },
    async goToServerList() {
      await this.checkITAccessAndGo('/server-list');
    },
    goToReport() {
      this.$router.push({ path: '/report' });
    },
    goToFingerScan() {
      this.$router.push({ path: '/finger-scan' });
    },
    async goToUserManager() {
      await this.checkAdminAccessAndGo('/user-manager');
    },
    async goToPrinterDashboard() {
      await this.checkITAccessAndGo('/printer-dashboard');
    },
    async goToAdminDocuments() {
      await this.checkAdminAccessAndGo('/admin-docs');
    },
    async goToKpiDashboard() {
      await this.checkAdminAccessAndGo('/kpi-setup');
    },
    async goToQiCommittees() {
      this.$router.push({ path: '/qi-committees' });
    },

    goToRevenueResult() {
      this.$router.push({ path: '/revenue-dashboard' });
    },
    async goToAssetManagement() {
      await this.checkITAccessAndGo('/asset-management');
    },
    goToComputerRepair() {
      this.$router.push({ path: '/computer-repair' });
    },
    goToGeneralRepair() {
      this.$router.push({ path: '/general-repair' });
    },
    async goToIpAddress() {
      await this.checkITAccessAndGo('/ip-address');
    },
    goToProcurement() {
      this.$router.push({ path: '/procurement' });
    },
    async goToSoftwareManagement() {
      await this.checkITAccessAndGo('/software-dashboard');
    },
    async goToCommunicationManagement() {
      await this.checkAdminAccessAndGo('/communication-dashboard');
    },
    goToComputerLoanForm() {
      this.$router.push({ path: '/computer-loan' });
    },
    async openRequisitionWarehouseModal() {
      if (!this.userProfile || !this.userProfile.id) {
        await this.fetchUserProfile();
      }

      this.warehouseModalMode = 'requisition';
      this.showWarehouseModal = true;
      this.loadingWarehouses = true;
      this.userWarehouses = [];

      try {
        const res = await axios.get('/api-digital/inventory/warehouses.php');
        if (res.data && res.data.status === 'success') {
          this.userWarehouses = (res.data.data || []).filter((w) => Number(w.active) === 1);
        }
      } catch (err) {
        console.error('Error fetching warehouses for requisition:', err);
      } finally {
        this.loadingWarehouses = false;
      }
    },
    async openWarehouseSelectModal() {
      if (!this.userProfile || !this.userProfile.id) {
        await this.fetchUserProfile();
      }

      this.warehouseModalMode = 'manage';
      this.showWarehouseModal = true;
      this.loadingWarehouses = true;
      this.userWarehouses = [];

      try {
        const userId = this.userProfile?.id || this.userProfile?.user_id || '';
        const isAdmin = this.isInventoryAdmin ? 1 : 0;
        const res = await axios.get(`/api-digital/inventory/warehouses.php?user_id=${userId}&is_admin=${isAdmin}`);
        if (res.data && res.data.status === 'success') {
          this.userWarehouses = res.data.data || [];
        }
      } catch (err) {
        console.error('Error fetching user warehouses:', err);
      } finally {
        this.loadingWarehouses = false;
      }
    },
    selectWarehouseAndEnter(wh) {
      if (this.warehouseModalMode === 'requisition') {
        if (!wh) return;
        localStorage.setItem('selected_warehouse_id', wh.id);
        localStorage.setItem('selected_warehouse_code', wh.code);
        localStorage.setItem('selected_warehouse_name', wh.name);
        this.showWarehouseModal = false;
        this.$router.push({
          path: '/inventory-requisition-form',
          query: { warehouse_id: wh.id, from: 'central_req' }
        });
        return;
      }

      if (wh) {
        localStorage.setItem('selected_warehouse_id', wh.id);
        localStorage.setItem('selected_warehouse_code', wh.code);
        localStorage.setItem('selected_warehouse_name', wh.name);
        if (wh.access_level) {
          localStorage.setItem('selected_warehouse_access_level', wh.access_level);
        }
        this.showWarehouseModal = false;
        this.$router.push({ path: '/inventory-dashboard', query: { warehouse_id: wh.id } });
      } else {
        localStorage.removeItem('selected_warehouse_id');
        localStorage.removeItem('selected_warehouse_code');
        localStorage.setItem('selected_warehouse_name', 'คลังทั้งหมด');
        this.showWarehouseModal = false;
        this.$router.push({ path: '/inventory-dashboard' });
      }
    },
    goToSettingsDirectly() {
      this.showWarehouseModal = false;
      this.$router.push({ path: '/inventory-dashboard', query: { tab: 'settings' } });
    },
    resetMenuFilters() {
      this.menuSearch = '';
      this.activeCategory = 'all';
    },
    filterMenuCards() {
      const root = this.$refs.menuGrid;
      if (!root) return;
      const q = String(this.menuSearch || '').trim().toLowerCase();
      const cat = this.activeCategory || 'all';
      let totalVisible = 0;

      const sections = root.querySelectorAll('.menu-category-section');
      sections.forEach((sec) => {
        const secCat = sec.dataset.cat || '';
        const catMatched = cat === 'all' || secCat === cat;
        if (!catMatched) {
          sec.style.display = 'none';
          return;
        }

        let secVisible = 0;
        const rows = sec.querySelectorAll('.row');
        rows.forEach((row) => {
          const cols = Array.from(row.children).filter((el) => el.querySelector('.nav-card'));
          let rowVisible = 0;
          cols.forEach((col) => {
            const card = col.querySelector('.nav-card');
            const titleText = (card?.querySelector('h6')?.textContent || '').toLowerCase();
            const subText = (card?.querySelector('p')?.textContent || '').toLowerCase();
            const attrText = (card?.querySelector('h6')?.getAttribute('title') || '').toLowerCase();
            const matched = q === '' || titleText.includes(q) || subText.includes(q) || attrText.includes(q);
            col.style.display = matched ? '' : 'none';
            if (matched) {
              rowVisible++;
              secVisible++;
              totalVisible++;
            }
          });
          row.style.display = rowVisible === 0 && (q !== '' || cat !== 'all') ? 'none' : '';
        });

        sec.style.display = secVisible === 0 && (q !== '' || cat !== 'all') ? 'none' : '';
      });

      this.visibleMenuCount = totalVisible;
    },
    logout() {
      this.openCloudDialog({
        variant: 'danger',
        icon: 'bi-box-arrow-right',
        title: 'ยืนยันการออกจากระบบ',
        message: 'คุณต้องการออกจากระบบใช่หรือไม่?',
        cancelText: 'ยกเลิก',
        confirmText: 'ออกจากระบบ',
        confirmIcon: 'bi bi-box-arrow-right',
        onConfirm: async () => {
          this.dialogModal.loading = true;
          try {
            await axios.post('/backend/logout.php');
          } catch {
            // Proceed with client logout even if network call fails
          }
          this.clearClientSession();
          this.openCloudDialog({
            variant: 'success',
            icon: 'bi-check-lg',
            title: 'ออกจากระบบเรียบร้อยแล้ว',
            message: 'กำลังพากลับไปยังหน้าเข้าสู่ระบบ...',
            autoClose: true
          });
          setTimeout(() => {
            this.dialogModal.open = false;
            this.$router.replace('/login');
          }, 1000);
        }
      });
    }
  },
  watch: {
    menuSearch() {
      this.$nextTick(() => this.filterMenuCards());
    },
    activeCategory() {
      this.$nextTick(() => this.filterMenuCards());
    }
  },
  mounted() {
    this.fetchUserProfile();
  }
};
</script>

<style scoped>
/* Page Background - Crisp White with Soft Lavender Undertone */
.page-container {
  background: linear-gradient(180deg, #faf8ff 0%, #ffffff 42%, #f9f7ff 100%);
}

/* Harmonize Primary Utilities inside HomeBackoffice to Vibrant Purple Theme */
.text-purple-theme,
.page-container :deep(.text-primary),
.text-primary {
  color: #6a00f4 !important;
}

.bg-primary {
  background: linear-gradient(135deg, #7b2ff7 0%, #5e00eb 100%) !important;
}

.bg-primary-subtle {
  background-color: #f3e8ff !important;
  color: #5e00eb !important;
}

.border-primary-subtle {
  border-color: #ddd6fe !important;
}

.btn-outline-primary {
  color: #6a00f4;
  border-color: #7b2ff7;
}

.btn-outline-primary:hover {
  background: linear-gradient(135deg, #7b2ff7 0%, #5e00eb 100%);
  border-color: #5e00eb;
  color: #ffffff;
}

/* Profile Hero Card - Matching Login Cloud-Wave Purple Palette */
.profile-card {
  background: linear-gradient(135deg, #7b2ff7 0%, #5e00eb 50%, #3c099c 100%);
  border: none;
  transition: transform 0.3s ease, box-shadow 0.3s ease;
  width: 100%;
  max-width: 1300px;
  min-height: 295px;
  box-shadow:
    0 24px 55px rgba(74, 12, 182, 0.24),
    0 8px 20px rgba(60, 9, 156, 0.12);
}

.profile-card:hover {
  transform: translateY(-2px);
  box-shadow:
    0 28px 62px rgba(74, 12, 182, 0.28),
    0 10px 24px rgba(60, 9, 156, 0.15);
}

.profile-glow-spot {
  position: absolute;
  top: -70px;
  right: 12%;
  width: 280px;
  height: 200px;
  background: radial-gradient(circle, rgba(56, 189, 248, 0.38) 0%, rgba(123, 47, 247, 0) 70%);
  pointer-events: none;
  z-index: 0;
}

.profile-cloud-accent {
  position: absolute;
  bottom: 0;
  left: 0;
  width: 100%;
  height: 95px;
  pointer-events: none;
  z-index: 0;
}

.dept-pill {
  background: #ffffff;
  border: 1.5px solid rgba(255, 255, 255, 0.85);
}

.text-dept-label {
  color: #2e1065;
}

.btn-logout-pill {
  background: #ffffff;
  color: #e11d48;
  border: none;
  box-shadow: 0 10px 24px rgba(24, 0, 68, 0.22);
  transition: transform 0.22s ease, box-shadow 0.22s ease, background-color 0.22s ease;
}

.btn-logout-pill:hover {
  background: #fff1f2;
  color: #be123c;
  box-shadow: 0 14px 28px rgba(24, 0, 68, 0.28);
}

.section-accent-bar {
  width: 6px;
  height: 26px;
  background: linear-gradient(180deg, #9d4edd 0%, #5e00eb 100%);
  box-shadow: 0 4px 10px rgba(94, 0, 235, 0.3);
}

.search-pill-box {
  border: 1.5px solid rgba(114, 46, 235, 0.14);
  box-shadow:
    0 8px 22px rgba(98, 0, 234, 0.08),
    0 2px 6px rgba(98, 0, 234, 0.03);
  transition: border-color 0.22s ease, box-shadow 0.22s ease;
}

.search-pill-box:focus-within {
  border-color: rgba(106, 0, 244, 0.55);
  box-shadow:
    0 10px 26px rgba(98, 0, 234, 0.15),
    0 0 0 4px rgba(114, 46, 235, 0.1);
}

.bg-decoration-circle-1,
.bg-decoration-circle-2 {
  position: absolute;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.1);
  pointer-events: none;
}

.bg-decoration-circle-1 {
  width: 300px;
  height: 300px;
  top: -100px;
  right: -50px;
  animation: floatCircle1 8s ease-in-out infinite alternate;
}

.bg-decoration-circle-2 {
  width: 200px;
  height: 200px;
  bottom: -50px;
  left: -50px;
  animation: floatCircle2 6s ease-in-out infinite alternate;
}

.profile-ecg-bg {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  pointer-events: none;
  z-index: 0;
  opacity: 0.9;
}

.ecg-track {
  fill: none;
  stroke: rgba(255, 255, 255, 0.14);
  stroke-width: 2.2;
  stroke-linecap: round;
  stroke-linejoin: round;
}

.ecg-pulse {
  fill: none;
  stroke: #ff4d6d;
  stroke-width: 3.4;
  stroke-linecap: round;
  stroke-linejoin: round;
  stroke-dasharray: 320 1400;
  stroke-dashoffset: 1720;
  animation: ecgSweep 3.4s linear infinite;
}

@keyframes ecgSweep {
  0% {
    stroke-dashoffset: 1720;
  }
  100% {
    stroke-dashoffset: 0;
  }
}

.avatar-ring {
  position: relative;
  width: 200px;
  height: 200px;
  display: flex;
  align-items: center;
  justify-content: center;
  animation: avatarGlow 3.2s ease-in-out infinite;
}

.avatar-ring::before {
  content: '';
  position: absolute;
  inset: -6px;
  border-radius: 50%;
  border: 2px dashed rgba(255, 255, 255, 0.45);
  animation: spinSlow 18s linear infinite;
  pointer-events: none;
}

.avatar-circle {
  width: 200px;
  height: 200px;
  background-color: #e2e8f0;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  border: 4px solid #fff;
  position: relative;
  z-index: 1;
}

.profile-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.status-badge {
  position: absolute;
  bottom: 10px;
  right: 15px;
  width: 20px;
  height: 20px;
  background-color: #078658;
  border: 3px solid #fff;
  border-radius: 50%;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  z-index: 2;
}

.status-badge::after {
  content: '';
  position: absolute;
  inset: -4px;
  border-radius: 50%;
  border: 2px solid #22c55e;
  animation: statusPulse 2s ease-out infinite;
}

@keyframes floatCircle1 {
  0% {
    transform: translate(0, 0) scale(1);
  }
  100% {
    transform: translate(-25px, 20px) scale(1.08);
  }
}

@keyframes floatCircle2 {
  0% {
    transform: translate(0, 0) scale(1);
  }
  100% {
    transform: translate(22px, -18px) scale(1.1);
  }
}

@keyframes avatarGlow {
  0%,
  100% {
    box-shadow: 0 0 0 0 rgba(255, 255, 255, 0.35);
  }
  50% {
    box-shadow: 0 0 0 12px rgba(255, 255, 255, 0);
  }
}

@keyframes spinSlow {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

@keyframes statusPulse {
  0% {
    transform: scale(0.95);
    opacity: 0.9;
  }
  100% {
    transform: scale(1.9);
    opacity: 0;
  }
}

.backdrop-blur {
  backdrop-filter: blur(5px);
}

.letter-spacing-1 {
  letter-spacing: 1px;
}

/* Nav Cards - Minimal Center Icon Tile Style (Purple-Violet Harmonized) */
.nav-card {
  --card-accent: #6a00f4;
  --card-accent-bg: rgba(106, 0, 244, 0.1);
  background: #ffffff !important;
  color: #1e1b4b !important;
  border: 1.5px solid #ede9fe !important;
  border-radius: 18px !important;
  box-shadow:
    0 6px 18px rgba(94, 0, 235, 0.05),
    0 1px 4px rgba(15, 23, 42, 0.03) !important;
  padding: 1.75rem 1rem !important;
  min-height: 148px;
  text-align: center;
  transition: all 0.24s cubic-bezier(0.16, 1, 0.3, 1);
}

.nav-card:hover {
  transform: translateY(-5px);
  border-color: var(--card-accent) !important;
  box-shadow:
    0 16px 32px -6px rgba(94, 0, 235, 0.15),
    0 4px 12px rgba(94, 0, 235, 0.06) !important;
}

.nav-card .card-bg-decoration {
  display: none !important;
}

.nav-card > .position-relative {
  align-items: center !important;
  justify-content: center !important;
  gap: 0.75rem;
}

.nav-card .d-flex.justify-content-between {
  justify-content: center !important;
  width: 100%;
  margin-bottom: 0 !important;
}

.nav-card .icon-box,
.nav-card .icon-box-small {
  background: transparent !important;
  border: none !important;
  backdrop-filter: none !important;
  width: auto !important;
  height: auto !important;
  margin: 0 !important;
  padding: 0 !important;
  color: var(--card-accent) !important;
  transition: transform 0.22s ease;
}

.nav-card .icon-box i,
.nav-card .icon-box-small i {
  font-size: 2.75rem !important;
  line-height: 1;
}

.nav-card .icon-box,
.nav-card .icon-box-small {
  transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), filter 0.3s ease;
}

.nav-card .icon-box i,
.nav-card .icon-box-small i {
  display: inline-block;
  animation: menuIconFloat 3.4s ease-in-out infinite;
  transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}

.row > [class*="col-"]:nth-child(2n) .nav-card .icon-box-small i {
  animation-delay: 0.4s;
}
.row > [class*="col-"]:nth-child(3n) .nav-card .icon-box-small i {
  animation-delay: 0.8s;
}
.row > [class*="col-"]:nth-child(4n) .nav-card .icon-box-small i {
  animation-delay: 1.2s;
}

.nav-card .icon-box-small i.bi-heart-pulse-fill {
  animation: menuHeartbeat 1.7s ease-in-out infinite;
}

.nav-card .icon-box-small i.bi-gear-fill,
.nav-card .icon-box-small i.bi-gear {
  animation: menuSlowSpin 9s linear infinite;
}

.nav-card:hover .icon-box,
.nav-card:hover .icon-box-small {
  transform: scale(1.12) translateY(-3px);
}

.nav-card:hover .icon-box i,
.nav-card:hover .icon-box-small i {
  animation: menuIconPop 0.55s cubic-bezier(0.34, 1.56, 0.64, 1);
}

.nav-card:hover .icon-box-small i.bi-gear-fill,
.nav-card:hover .icon-box-small i.bi-gear {
  animation: menuSlowSpin 1.6s linear infinite;
}

@keyframes menuIconFloat {
  0%, 100% {
    transform: translateY(0px);
  }
  50% {
    transform: translateY(-3px);
  }
}

@keyframes menuIconPop {
  0% {
    transform: scale(1) rotate(0deg);
  }
  35% {
    transform: scale(1.22) rotate(-8deg);
  }
  70% {
    transform: scale(1.12) rotate(6deg);
  }
  100% {
    transform: scale(1.14) rotate(0deg);
  }
}

@keyframes menuHeartbeat {
  0%, 100% {
    transform: scale(1);
  }
  15% {
    transform: scale(1.18);
  }
  30% {
    transform: scale(1);
  }
  45% {
    transform: scale(1.14);
  }
  60% {
    transform: scale(1);
  }
}

@keyframes menuSlowSpin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .nav-card .icon-box i,
  .nav-card .icon-box-small i {
    animation: none !important;
  }
}

.nav-card h6,
.nav-card .fw-bold.text-white {
  color: #1f2937 !important;
  font-size: 0.95rem !important;
  font-weight: 700 !important;
  margin: 0 !important;
  white-space: normal !important;
  line-height: 1.35;
}

.nav-card p.text-white-50,
.nav-card p.text-muted {
  display: -webkit-box !important;
  -webkit-line-clamp: 1;
  -webkit-box-orient: vertical;
  overflow: hidden;
  color: #7c7496 !important;
  font-size: 0.76rem !important;
  font-weight: 400 !important;
  line-height: 1.35 !important;
  margin: -2px 0 0 0 !important;
  flex-grow: 0 !important;
}

.nav-card .mt-auto.text-white,
.nav-card .mt-auto.fw-bold,
.nav-card .d-flex.mt-auto {
  display: none !important;
}

/* Profile Skeleton Shimmer */
.profile-skeleton-card {
  pointer-events: none;
}

.skeleton-shimmer {
  background: linear-gradient(
    90deg,
    rgba(255, 255, 255, 0.14) 25%,
    rgba(255, 255, 255, 0.3) 50%,
    rgba(255, 255, 255, 0.14) 75%
  );
  background-size: 200% 100%;
  animation: skeletonWave 1.5s infinite linear;
}

@keyframes skeletonWave {
  0% {
    background-position: 200% 0;
  }
  100% {
    background-position: -200% 0;
  }
}

/* Category Filter Pills */
.cat-filter-pill {
  border: 1.5px solid #e6dff9;
  background: #ffffff;
  color: #5b5470;
  border-radius: 999px;
  padding: 6px 15px;
  font-size: 0.82rem;
  font-weight: 600;
  transition: all 0.2s ease;
  box-shadow: 0 2px 8px rgba(94, 0, 235, 0.04);
}

.cat-filter-pill:hover {
  border-color: #8b2cf5;
  color: #5e00eb;
  background: #faf7ff;
}

.cat-filter-pill.active {
  background: linear-gradient(135deg, #8b2cf5 0%, #5e00eb 100%);
  border-color: transparent;
  color: #ffffff;
  box-shadow: 0 6px 16px rgba(94, 0, 235, 0.28);
}

/* Pinned Quick Access Box */
.pinned-menus-box {
  background: linear-gradient(135deg, rgba(139, 44, 245, 0.06) 0%, rgba(94, 0, 235, 0.03) 100%);
  border: 1.5px dashed #d8b4fe;
}

.text-purple-dark {
  color: #3b0764;
}

/* Pin Star Toggle Button on Cards */
.nav-card :deep(.pin-star-btn),
.pin-star-btn {
  position: absolute;
  top: 10px;
  left: 10px;
  z-index: 4;
  width: 30px;
  height: 30px;
  border-radius: 50%;
  border: none;
  background: transparent;
  color: #cbd5e1;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 0.92rem;
  opacity: 0;
  transition: opacity 0.2s ease, transform 0.2s ease, background-color 0.2s ease, color 0.2s ease;
}

.nav-card:hover :deep(.pin-star-btn),
.nav-card:hover .pin-star-btn,
.nav-card :deep(.pin-star-btn.is-pinned),
.pin-star-btn.is-pinned {
  opacity: 1;
}

.nav-card :deep(.pin-star-btn:hover),
.pin-star-btn:hover {
  background: #fef9c3;
  color: #eab308;
  transform: scale(1.14);
}

.nav-card :deep(.pin-star-btn.is-pinned),
.pin-star-btn.is-pinned {
  color: #f59e0b;
  background: #fffbeb;
  box-shadow: 0 2px 8px rgba(245, 158, 11, 0.2);
}

/* Live Pending Action Badge on Menu Cards */
.menu-live-badge {
  position: absolute;
  top: 10px;
  right: 10px;
  z-index: 4;
  padding: 3px 10px;
  border-radius: 999px;
  background: linear-gradient(135deg, #f43f5e 0%, #e11d48 100%);
  color: #ffffff;
  font-size: 0.68rem;
  font-weight: 700;
  box-shadow: 0 4px 12px rgba(225, 29, 72, 0.3);
  animation: badgeSoftPulse 2.4s ease-in-out infinite;
}

@keyframes badgeSoftPulse {
  0%, 100% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.05);
  }
}

/* Mobile Responsive Refinements */
@media (max-width: 767.98px) {
  .profile-card {
    min-height: auto;
  }
  .avatar-ring,
  .avatar-circle {
    width: 118px;
    height: 118px;
  }
  .status-badge {
    bottom: 4px;
    right: 8px;
    width: 16px;
    height: 16px;
  }
  .nav-card {
    padding: 1.35rem 0.75rem !important;
    min-height: 136px;
  }
  .nav-card .icon-box-small i {
    font-size: 2.3rem !important;
  }
  .nav-card :deep(.pin-star-btn),
  .pin-star-btn {
    opacity: 0.85;
  }
}

.nav-card .badge.bg-white {
  position: absolute;
  top: -8px;
  right: -2px;
  background-color: var(--card-accent-bg) !important;
  color: var(--card-accent) !important;
  font-size: 0.65rem !important;
}

.nav-card.bg-gradient-purple {
  --card-accent: #6a00f4;
  --card-accent-bg: rgba(106, 0, 244, 0.12);
}
.nav-card.bg-gradient-blue {
  --card-accent: #6366f1;
  --card-accent-bg: rgba(99, 102, 241, 0.12);
}
.nav-card.bg-gradient-teal {
  --card-accent: #0d9488;
  --card-accent-bg: rgba(13, 148, 136, 0.12);
}
.nav-card.bg-gradient-orange {
  --card-accent: #f97316;
  --card-accent-bg: rgba(249, 115, 22, 0.12);
}
.nav-card.bg-gradient-pink {
  --card-accent: #db2777;
  --card-accent-bg: rgba(219, 39, 119, 0.12);
}
.nav-card.bg-gradient-green {
  --card-accent: #10b981;
  --card-accent-bg: rgba(16, 185, 129, 0.12);
}
.nav-card.bg-gradient-indigo {
  --card-accent: #8b5cf6;
  --card-accent-bg: rgba(139, 92, 246, 0.12);
}
.nav-card.bg-gradient-cyan {
  --card-accent: #06b6d4;
  --card-accent-bg: rgba(6, 182, 212, 0.12);
}
.nav-card.bg-gradient-red {
  --card-accent: #e11d48;
  --card-accent-bg: rgba(225, 29, 72, 0.12);
}
.nav-card.bg-gradient-dark {
  --card-accent: #4c1d95;
  --card-accent-bg: rgba(76, 29, 149, 0.12);
}

.icon-box {
  width: 64px;
  height: 64px;
}

.icon-box-small {
  width: 42px;
  height: 42px;
}

.bg-gradient-purple {
  background: linear-gradient(135deg, #8b2cf5 0%, #5e00eb 55%, #3c099c 100%);
}
.bg-gradient-blue {
  background: linear-gradient(135deg, #6366f1 0%, #4338ca 100%);
}
.bg-gradient-teal {
  background: linear-gradient(135deg, #20c997 0%, #05662c 100%);
}
.bg-gradient-orange {
  background: linear-gradient(135deg, #fd7e14 0%, #d63384 100%);
}
.bg-gradient-pink {
  background: linear-gradient(135deg, #e83e8c 0%, #6f42c1 100%);
}
.bg-gradient-green {
  background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
}
.bg-gradient-indigo {
  background: linear-gradient(135deg, #6610f2 0%, #0d6efd 100%);
}
.bg-gradient-cyan {
  background: linear-gradient(135deg, #17a2b8 0%, #0dcaf0 100%);
}
.bg-gradient-red {
  background: linear-gradient(135deg, #ff416c 0%, #ff4b2b 100%);
}

.bg-purple-subtle {
  background-color: rgba(111, 66, 193, 0.1);
}
.text-purple {
  color: #6f42c1;
}

.bg-blue-subtle {
  background-color: rgba(13, 110, 253, 0.1);
}
.bg-teal-subtle {
  background-color: rgba(32, 201, 151, 0.1);
}
.text-teal {
  color: #198754;
}

.card-bg-decoration {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 6px;
}

.group:hover .group-hover-opacity-10 {
  opacity: 0.1 !important;
  height: 100%;
}

.group:hover .group-hover-translate-x {
  transform: translateX(5px);
}

.transition-all {
  transition: all 0.3s ease;
}
.transition-transform {
  transition: transform 0.3s ease;
}

.hover-scale {
  transition: transform 0.2s ease;
}
.hover-scale:hover {
  transform: scale(1.05);
}

/* Animations */
.fade-in-up {
  animation: fadeInUp 0.8s ease-out;
}

.delay-100 {
  animation-delay: 0.1s;
}

@keyframes fadeInUp {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* Warehouse Selection Modal Styles */
.warehouse-card {
  transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
  border: 1.5px solid #ede9fe;
}
.warehouse-card:hover {
  transform: translateY(-3px);
  border-color: #7b2ff7 !important;
  box-shadow: 0 12px 26px -5px rgba(94, 0, 235, 0.16), 0 6px 10px -6px rgba(94, 0, 235, 0.08) !important;
}
.wh-icon-box {
  width: 48px;
  height: 48px;
}
.dept-schedule-list-row {
  transition: background-color 0.18s ease;
}
.dept-schedule-list-row:hover {
  background-color: #faf7ff;
}
.dept-schedule-list-row:hover .dept-enter-btn {
  background-color: #5e00eb;
  border-color: #5e00eb;
  color: #fff;
}
.animate-fade-in-up {
  animation: fadeInUpModal 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes fadeInUpModal {
  from {
    opacity: 0;
    transform: translateY(16px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* Custom Cloud-Wave Dialog Modal (Logout / Choices / Alerts) */
.cw-dialog-backdrop {
  position: fixed;
  inset: 0;
  z-index: 2050;
  background: rgba(23, 11, 56, 0.48);
  backdrop-filter: blur(6px);
  -webkit-backdrop-filter: blur(6px);
}

.cw-dialog-card {
  width: 100%;
  max-width: 430px;
  background: #ffffff;
  border-radius: 26px;
  box-shadow:
    0 28px 65px rgba(58, 8, 150, 0.3),
    0 8px 20px rgba(15, 23, 42, 0.12);
}

.cw-dialog-header {
  height: 128px;
  background: linear-gradient(135deg, #8b2cf5 0%, #5e00eb 52%, #3c099c 100%);
}

.cw-dialog-glow {
  position: absolute;
  top: -35px;
  right: 12%;
  width: 150px;
  height: 120px;
  background: radial-gradient(circle, rgba(56, 189, 248, 0.42) 0%, rgba(123, 47, 247, 0) 70%);
  pointer-events: none;
}

.cw-cloud-wave {
  position: absolute;
  bottom: -1px;
  left: 0;
  width: 100%;
  height: 62px;
  pointer-events: none;
  filter: drop-shadow(0 -5px 8px rgba(24, 0, 68, 0.18));
}

.btn-cw-close {
  position: absolute;
  top: 14px;
  right: 14px;
  width: 34px;
  height: 34px;
  border-radius: 50%;
  border: none;
  background: rgba(255, 255, 255, 0.18);
  color: #ffffff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 0.9rem;
  cursor: pointer;
  transition: background 0.2s ease, transform 0.2s ease;
  z-index: 3;
}

.btn-cw-close:hover {
  background: rgba(255, 255, 255, 0.32);
  transform: rotate(90deg);
}

.cw-floating-icon {
  position: absolute;
  left: 50%;
  bottom: 4px;
  transform: translateX(-50%);
  width: 64px;
  height: 64px;
  border-radius: 20px;
  background: linear-gradient(135deg, #9d4edd 0%, #5a00e6 100%);
  border: 4px solid #ffffff;
  color: #ffffff;
  font-size: 1.65rem;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 10px 24px rgba(90, 0, 230, 0.32);
  z-index: 2;
}

.cw-floating-icon.is-danger {
  background: linear-gradient(135deg, #ff4d6d 0%, #e11d48 100%);
  box-shadow: 0 10px 24px rgba(225, 29, 72, 0.36);
}

.cw-floating-icon.is-success {
  background: linear-gradient(135deg, #10b981 0%, #059669 100%);
  box-shadow: 0 10px 24px rgba(16, 185, 129, 0.34);
}

.cw-floating-icon.is-warning {
  background: linear-gradient(135deg, #fbbf24 0%, #f97316 100%);
  box-shadow: 0 10px 24px rgba(249, 115, 22, 0.34);
}

.cw-dialog-title {
  font-size: 1.5rem;
  font-weight: 800;
  color: #6a00f4;
  letter-spacing: -0.01em;
}

.text-cw-danger {
  color: #e11d48 !important;
}

.text-cw-success {
  color: #059669 !important;
}

.text-cw-warning {
  color: #d97706 !important;
}

.cw-dialog-subtitle {
  font-size: 0.92rem;
  line-height: 1.6;
  color: #5b5470;
}

.btn-cw-cancel {
  min-width: 115px;
  padding: 10px 24px;
  border-radius: 999px;
  border: 1.5px solid #e4dcf7;
  background: #f8f6fe;
  color: #645c7c;
  font-size: 0.92rem;
  font-weight: 600;
  transition: all 0.2s ease;
}

.btn-cw-cancel:hover:not(:disabled) {
  background: #ede8fb;
  color: #480ca8;
}

.btn-cw-confirm {
  min-width: 155px;
  padding: 10px 28px;
  border: none;
  border-radius: 999px;
  background: linear-gradient(90deg, #9d4edd 0%, #6507f2 52%, #480ca8 100%);
  color: #ffffff;
  font-size: 0.94rem;
  font-weight: 700;
  box-shadow: 0 10px 24px rgba(98, 0, 234, 0.34);
  transition: transform 0.22s ease, box-shadow 0.22s ease, filter 0.22s ease;
}

.btn-cw-confirm.is-danger {
  background: linear-gradient(90deg, #ff4d6d 0%, #e11d48 55%, #be123c 100%);
  box-shadow: 0 10px 24px rgba(225, 29, 72, 0.34);
}

.btn-cw-confirm:hover:not(:disabled) {
  transform: translateY(-2px);
  filter: brightness(1.04);
}

.btn-cw-confirm:disabled,
.btn-cw-cancel:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.cw-progress-track {
  width: 165px;
  height: 5px;
  border-radius: 999px;
  background: #ede9fe;
  overflow: hidden;
}

.cw-progress-bar {
  height: 100%;
  width: 100%;
  border-radius: 999px;
  background: linear-gradient(90deg, #9d4edd 0%, #5e00eb 100%);
  animation: cwShrink 1s linear forwards;
  transform-origin: left center;
}

@keyframes cwShrink {
  from {
    transform: scaleX(1);
  }
  to {
    transform: scaleX(0);
  }
}

.cw-modal-pop-enter-active,
.cw-modal-pop-leave-active {
  transition: opacity 0.24s ease;
}
.cw-modal-pop-enter-active .cw-dialog-card {
  animation: cwPopIn 0.28s cubic-bezier(0.16, 1, 0.3, 1);
}
.cw-modal-pop-leave-active .cw-dialog-card {
  transition: transform 0.18s ease;
  transform: scale(0.95) translateY(8px);
}
.cw-modal-pop-enter-from,
.cw-modal-pop-leave-to {
  opacity: 0;
}

@keyframes cwPopIn {
  0% {
    opacity: 0;
    transform: scale(0.9) translateY(14px);
  }
  100% {
    opacity: 1;
    transform: scale(1) translateY(0);
  }
}
</style>
