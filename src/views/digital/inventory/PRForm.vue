<template>
  <div class="page-container min-vh-100 bg-light py-4 pr-page-wrap">
    <div class="container-fluid px-4 px-md-5">
      <!-- Header -->
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
              <li class="breadcrumb-item"><router-link to="/home-backoffice">หน้าหลัก</router-link></li>
              <li class="breadcrumb-item"><router-link to="/inventory-dashboard">Inventory Dashboard</router-link></li>
              <li class="breadcrumb-item"><router-link to="/inventory-pr">ขอซื้อ (PR)</router-link></li>
              <li class="breadcrumb-item active" aria-current="page">{{ isEdit ? pr.pr_number : 'สร้างใบขอซื้อใหม่' }}</li>
            </ol>
          </nav>
          <h2 class="fw-bold text-danger mb-0">
            <i class="bi bi-file-earmark-plus me-2"></i>{{ isEdit ? 'ใบขอซื้อ: ' + pr.pr_number : 'สร้างใบขอซื้อใหม่ (PR)' }}
          </h2>
        </div>
        <div class="d-flex gap-2">
          <button v-if="isEdit" type="button" class="btn btn-success rounded-pill fw-bold shadow-sm" @click="openPrintModal">
            <i class="bi bi-printer-fill me-1"></i> พิมพ์ใบขอซื้อเสนอ ผอ.
          </button>
          <button class="btn btn-outline-danger rounded-pill fw-bold shadow-sm" @click="$router.push('/inventory-po-form')">
            <i class="bi bi-cart-check me-1"></i> ระบบสั่งซื้อเวชภัณฑ์ (PO)
          </button>
          <button class="btn btn-outline-secondary rounded-pill fw-bold shadow-sm" @click="$router.go(-1)">
            <i class="bi bi-arrow-left me-2"></i>ย้อนกลับ
          </button>
        </div>
      </div>

      <div class="row justify-content-center">
        <div class="col-lg-12">
          <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 p-md-5">
              
              <!-- Status & Print Action Banner -->
              <div v-if="isEdit" class="card border border-success-subtle bg-success-subtle bg-opacity-10 rounded-4 p-3 mb-4 shadow-xs">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                  <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                      <span class="badge bg-success text-white rounded-pill px-3 py-1">
                        <i class="bi bi-file-earmark-check me-1"></i>บันทึกใบขอซื้อเรียบร้อย
                      </span>
                      <span class="fw-bold text-dark fs-6">{{ pr.pr_number }}</span>
                    </div>
                    <div class="small text-muted">
                      <i class="bi bi-info-circle me-1"></i>ระบบไม่ต้องอนุมัติออนไลน์ สามารถกดปุ่ม <strong>"พิมพ์ใบขอซื้อเสนอ ผอ."</strong> เพื่อพิมพ์เอกสารเสนอ ผอ. ลงนามตัวจริงได้ทันที หรือแก้ไขข้อมูล/รายการ และกด <strong>"บันทึกการแก้ไข"</strong> ได้ตลอดเวลา
                    </div>
                  </div>
                  <div class="d-flex gap-2">
                    <button type="button" class="btn btn-success rounded-pill px-4 py-2 fw-bold shadow-sm d-flex align-items-center gap-2" @click="openPrintModal">
                      <i class="bi bi-printer-fill"></i>
                      <span>พิมพ์ใบขอซื้อเสนอ ผอ.</span>
                    </button>
                  </div>
                </div>
              </div>

              <form @submit.prevent="savePR">
                <!-- Section 1: ข้อมูลใบขอซื้อ -->
                <div class="mb-4">
                  <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                    <h5 class="fw-bold mb-0 text-danger">
                      <i class="bi bi-info-circle me-1"></i> 1. ข้อมูลใบขอซื้อ
                    </h5>
                    <span v-if="isEdit" class="badge bg-warning text-dark rounded-pill px-3 py-1">
                      <i class="bi bi-pencil-square me-1"></i>กำลังแก้ไขข้อมูล PR
                    </span>
                  </div>
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label">เลือกคลังวัสดุ <span class="text-danger">*</span></label>
                      <select class="form-select" v-model="pr.warehouse_id" @change="fetchItemsForWarehouse" required>
                        <option value="">-- เลือกคลัง --</option>
                        <option v-for="w in warehouses" :key="w.id" :value="w.id">[{{ w.code }}] {{ w.name }}</option>
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label">วันที่ขอซื้อ <span class="text-danger">*</span></label>
                      <input type="date" class="form-control" v-model="pr.request_date" required>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label">ผู้ขอซื้อ <span class="text-danger">*</span></label>
                      <input type="text" class="form-control" v-model="pr.requester_name" required placeholder="ระบุชื่อ-สกุล">
                    </div>
                    <div class="col-md-12">
                      <label class="form-label">เรื่อง</label>
                      <input type="text" class="form-control" v-model="pr.subject" placeholder="เช่น ขออนุมัติจัดซื้อวัสดุคอมพิวเตอร์ (หากไม่ระบุจะใช้ชื่อเรื่องมาตรฐาน)">
                    </div>
                    <div class="col-md-12">
                      <label class="form-label">เหตุผลการขอซื้อ</label>
                      <textarea class="form-control" v-model="pr.reason" rows="2" placeholder="เช่น เพื่อสำรองใช้ในคลัง..."></textarea>
                    </div>
                  </div>
                </div>

                <!-- Section 2: รายการวัสดุ -->
                <div class="mb-4">
                  <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                    <h5 class="fw-bold mb-0 text-danger">
                      <i class="bi bi-cart-plus me-1"></i> 2. รายการวัสดุที่ต้องการสั่งซื้อ
                    </h5>
                    <div class="d-flex flex-wrap gap-2">
                      <button
                        type="button"
                        class="btn btn-sm btn-warning text-dark rounded-pill shadow-sm fw-bold"
                        @click="openReorderModal"
                      >
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        รายการที่ถึงจุดสั่ง
                        <span v-if="reorderReachedItems.length > 0" class="badge bg-danger text-white rounded-pill ms-1">
                          {{ reorderReachedItems.length }}
                        </span>
                      </button>
                      <button type="button" class="btn btn-sm btn-primary rounded-pill shadow-sm" @click="openItemModal">
                        <i class="bi bi-plus-circle me-1"></i> เพิ่มรายการ
                      </button>
                    </div>
                  </div>

                  <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                      <thead class="table-light">
                        <tr>
                          <th>รหัส</th>
                          <th>รายการวัสดุ</th>
                          <th>จำนวนที่ขอ <span class="text-danger">*</span></th>
                          <th>หน่วยนับ</th>
                          <th width="80" class="text-center">ลบ</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr v-if="pr.items.length === 0">
                          <td colspan="5" class="text-center py-4 text-muted">ยังไม่มีรายการวัสดุ</td>
                        </tr>
                        <tr v-for="(item, index) in pr.items" :key="index">
                          <td>{{ item.item_code }}</td>
                          <td>{{ item.item_name }}</td>
                          <td style="width: 150px;">
                            <input type="number" class="form-control form-control-sm text-end" v-model.number="item.qty_requested" min="1" required>
                          </td>
                          <td>{{ item.unit_name }}</td>
                          <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-danger border-0" @click="removeItem(index)">
                              <i class="bi bi-trash"></i>
                            </button>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>

                <!-- Submit Buttons -->
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 mt-5">
                  <div>
                    <button v-if="isEdit" type="button" class="btn btn-outline-danger px-4 rounded-pill fw-bold shadow-sm" @click="deleteThisPR">
                      <i class="bi bi-trash-fill me-1"></i> ลบใบขอซื้อนี้
                    </button>
                  </div>
                  <div class="d-flex flex-wrap gap-2 justify-content-end">
                    <button type="button" class="btn btn-light border px-4 rounded-pill fw-bold shadow-sm" @click="$router.push('/inventory-pr')">
                      <i class="bi bi-arrow-left"></i> กลับหน้ารายการ
                    </button>
                    <button v-if="isEdit" type="button" class="btn btn-outline-success px-4 rounded-pill fw-bold shadow-sm" @click="openPrintModal">
                      <i class="bi bi-printer-fill me-1"></i> พิมพ์ใบขอซื้อเสนอ ผอ.
                    </button>
                    <button type="submit" class="btn btn-danger px-4 rounded-pill fw-bold shadow-sm" :disabled="saving">
                      <span v-if="saving" class="spinner-border spinner-border-sm me-2"></span>
                      <i class="bi bi-save me-1" v-else></i> {{ isEdit ? 'บันทึกการแก้ไข' : 'บันทึกใบขอซื้อ' }}
                    </button>
                  </div>
                </div>
              </form>

            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ======================================================= -->
    <!-- MODAL: พิมพ์ใบขอซื้อ (Print PR Preview Modal)           -->
    <!-- ======================================================= -->
    <div v-if="showPrintModal" class="modal-backdrop fade show no-print"></div>
    <div v-if="showPrintModal" class="modal fade show d-block pr-modal-root" tabindex="-1">
      <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
          <div class="modal-header border-bottom p-3 d-flex justify-content-between align-items-center no-print">
            <h5 class="modal-title fw-bold text-dark">
              <i class="bi bi-printer-fill me-2 text-danger"></i>พิมพ์ใบขอซื้อพัสดุ (PR) เสนอ ผอ. ลงนาม
            </h5>
            <div class="d-flex gap-2">
              <button type="button" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm" @click="executePrint">
                <i class="bi bi-printer-fill me-1"></i> สั่งพิมพ์เอกสาร (Print)
              </button>
              <button type="button" class="btn-close" @click="showPrintModal = false"></button>
            </div>
          </div>

          <div class="modal-body p-4 bg-light">
            <!-- Printable Area (A4 Layout) -->
            <div id="printable-pr-area" class="print-page bg-white mx-auto rounded-3 shadow-sm" style="max-width: 210mm; padding: 2.5cm 2cm 2cm 3cm; font-family: 'THSarabunPSK', 'TH SarabunPSK', 'Sarabun', sans-serif; color: #000;">
              
              <!-- Memo Header -->
              <div class="position-relative text-center mb-3" style="padding-top: 0.45cm;">
                <img src="../../../assets/krut.png" alt="Garuda" class="position-absolute" style="left: 0; top: 0; height: 2.1cm;" />
                <h1 class="fw-bold mb-0" style="font-size: 26pt; letter-spacing: 1px;">บันทึกข้อความ</h1>
              </div>

              <!-- Memo Metadata -->
              <div class="mb-2" style="font-size: 16pt; line-height: 1.35;">
                <div class="d-flex align-items-baseline mb-1">
                  <strong class="text-nowrap me-2">ส่วนราชการ</strong>
                  <span class="border-bottom border-dark border-dotted flex-grow-1 ps-2">
                    โรงพยาบาลชานุมาน {{ pr.department_name || 'กลุ่มงาน...' }} โทร. 045466009
                  </span>
                </div>

                <div class="row g-2 align-items-baseline mb-1">
                  <div class="col-6 d-flex align-items-baseline">
                    <strong class="text-nowrap me-2">ที่</strong>
                    <span class="border-bottom border-dark border-dotted flex-grow-1 ps-2 text-nowrap">
                      อจ 0033.314/
                    </span>
                  </div>
                  <div class="col-6 d-flex align-items-baseline">
                    <strong class="text-nowrap me-2">วันที่</strong>
                    <span class="border-bottom border-dark border-dotted flex-grow-1 ps-2 text-nowrap">
                      {{ formatThaiDateFull(pr.request_date) }}
                    </span>
                  </div>
                </div>

                <div class="d-flex align-items-baseline mb-1">
                  <strong class="text-nowrap me-2">เรื่อง</strong>
                  <span class="border-bottom border-dark border-dotted flex-grow-1 ps-2">
                    {{ pr.subject || ('ขออนุมัติจัดซื้อพัสดุ จำนวน ' + (pr.items ? pr.items.length : 0) + ' รายการ') }}
                  </span>
                </div>

                <div class="d-flex align-items-baseline mt-1">
                  <strong class="text-nowrap me-2">เรียน</strong>
                  <span class="ps-1">ผู้อำนวยการโรงพยาบาลชานุมาน</span>
                </div>
              </div>

              <!-- Memo Body -->
              <div class="mb-2 text-justify" style="font-size: 16pt; text-indent: 2.5cm; line-height: 1.35;">
                ด้วย {{ pr.department_name || 'กลุ่มงาน...' }} โรงพยาบาลชานุมาน มีความประสงค์จะ{{ memoPurposeText(pr.subject) }} เพื่อใช้ในการปฏิบัติราชการและการให้บริการผู้ป่วย โดยมีเหตุผลความจำเป็น ดังนี้:
                <span>{{ pr.reason || 'เพื่อสำรองใช้ในคลังและสนับสนุนการให้บริการทางการแพทย์' }}</span>
                โดยขออนุมัติจัดซื้อตามรายการและจำนวน ดังต่อไปนี้
              </div>

              <!-- Items Table -->
              <table class="table table-bordered border-dark table-sm align-middle mb-2" style="font-size: 14pt;">
                <thead class="text-center" style="background-color: #f2f2f2;">
                  <tr>
                    <th style="width: 10%;">ลำดับ</th>
                    <th>รายการพัสดุ / เวชภัณฑ์</th>
                    <th style="width: 16%;">จำนวนขอ</th>
                    <th style="width: 16%;">หน่วยนับ</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(it, i) in pr.items" :key="i">
                    <td class="text-center">{{ i + 1 }}</td>
                    <td>{{ it.item_name }}</td>
                    <td class="text-center">{{ it.qty_requested }}</td>
                    <td class="text-center">{{ it.unit_name || 'หน่วย' }}</td>
                  </tr>
                </tbody>
              </table>

              <div class="mb-3" style="font-size: 16pt; text-indent: 2.5cm;">
                จึงเรียนมาเพื่อโปรดพิจารณาอนุมัติ
              </div>

              <!-- Signatures Section: 3 Levels for Manual Signing -->
              <div class="row mt-2" style="font-size: 15pt; line-height: 1.3;">
                <!-- Signer 1: Requester -->
                <div class="col-6 text-center mb-3">
                  <div class="mb-3 text-nowrap">ลงชื่อ........................................ผู้ขอซื้อ</div>
                  <div>( {{ pr.requester_name }} )</div>
                  <div>ตำแหน่ง {{ pr.requester_position || '........................................' }}</div>
                  <div class="text-muted small mt-1">วันที่ {{ formatThaiDateFull(pr.request_date) }}</div>
                </div>

                <!-- Signer 2: Head of Department -->
                <div class="col-6 text-center mb-3">
                  <div class="text-start ps-3 mb-1 small">
                    <div>ความเห็น: [ &nbsp; ] เห็นควรจัดซื้อ &nbsp; [ &nbsp; ] อื่นๆ ....................</div>
                  </div>
                  <div class="mb-3 text-nowrap">ลงชื่อ........................................หัวหน้ากลุ่มงาน</div>
                  <div>( {{ pr.head_name || '........................................' }} )</div>
                  <div>ตำแหน่ง {{ pr.head_position || '........................................' }}</div>
                  <div class="text-muted small mt-1">วันที่ {{ formatThaiDateFull(pr.request_date) }}</div>
                </div>

                <!-- Signer 3: Director (ผอ. เซ็นอนุมัติ) -->
                <div class="col-12 mt-1">
                  <div class="border border-dark p-2 rounded-2 mx-auto" style="max-width: 440px;">
                    <div class="fw-bold mb-1 text-center" style="font-size: 16pt;">
                      คำสั่ง / การอนุมัติของผู้อำนวยการโรงพยาบาลชานุมาน
                    </div>
                    <div class="mb-2 d-flex justify-content-center gap-3">
                      <label><input type="checkbox" disabled /> อนุมัติให้จัดซื้อได้</label>
                      <label><input type="checkbox" disabled /> ไม่อนุมัติ</label>
                      <label><input type="checkbox" disabled /> อื่นๆ</label>
                    </div>
                    <div class="text-center">
                      <div class="mb-3 text-nowrap">ลงชื่อ........................................ผู้อนุมัติ</div>
                      <div>(นายธนากร  คนเพียร)</div>
                      <div>ผู้อำนวยการโรงพยาบาลชานุมาน</div>
                      <div class="mt-1">วันที่......../......../........</div>
                    </div>
                  </div>
                </div>
              </div>

            </div>
          </div>

          <div class="modal-footer border-top p-3 no-print">
            <button type="button" class="btn btn-secondary rounded-pill px-4" @click="showPrintModal = false">ปิด</button>
            <button type="button" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm" @click="executePrint">
              <i class="bi bi-printer-fill me-1"></i> สั่งพิมพ์เอกสาร (Print)
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal เลือกวัสดุ -->
    <div class="modal fade" id="itemModal" tabindex="-1">
      <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 rounded-4 shadow">
          <div class="modal-header bg-primary text-white border-bottom-0 rounded-top-4">
            <h5 class="modal-title fw-bold"><i class="bi bi-search me-2"></i>เลือกรายการวัสดุ</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body p-4">
            <input type="text" class="form-control form-control-lg mb-3 rounded-pill bg-light border-0 px-4" v-model="searchItemQuery" placeholder="พิมพ์ชื่อหรือรหัสวัสดุเพื่อค้นหา...">
            <div class="table-responsive" style="max-height: 400px;">
              <table class="table table-hover align-middle">
                <thead class="table-light sticky-top">
                  <tr>
                    <th>รหัส</th>
                    <th>ชื่อรายการ</th>
                    <th>หน่วย</th>
                    <th width="100">เลือก</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="item in filteredItems" :key="item.id">
                    <td>{{ item.item_code }}</td>
                    <td>{{ item.item_name }}</td>
                    <td>{{ item.unit_name }}</td>
                    <td>
                      <button class="btn btn-sm btn-outline-primary rounded-pill w-100 fw-bold" @click="selectItem(item)" :disabled="isItemAlreadyAdded(item.id)">
                        {{ isItemAlreadyAdded(item.id) ? 'เลือกแล้ว' : 'เพิ่ม' }}
                      </button>
                    </td>
                  </tr>
                  <tr v-if="filteredItems.length === 0">
                    <td colspan="4" class="text-center py-4 text-muted">ไม่พบรายการวัสดุ</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal รายการที่ถึงจุดสั่ง -->
    <div class="modal fade" id="reorderModal" tabindex="-1">
      <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 shadow">
          <div class="modal-header bg-warning text-dark border-bottom-0 rounded-top-4">
            <h5 class="modal-title fw-bold">
              <i class="bi bi-exclamation-triangle-fill me-2 text-danger"></i>รายการวัสดุที่ถึงจุดสั่งซื้อ (Reorder Point / ขั้นต่ำ)
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body p-4">
            <div v-if="reorderReachedItems.length === 0" class="text-center py-5 text-muted">
              <i class="bi bi-check-circle-fill text-success fs-1 d-block mb-2"></i>
              <div>ไม่พบรายการที่ถึงจุดสั่งซื้อในคลังนี้</div>
              <small class="text-muted">กรุณาตรวจสอบว่าได้กำหนด "จุดสั่งซื้อ (Reorder Point)" หรือ "Stock ขั้นต่ำ" ไว้ในหน้าตั้งค่าคลังแล้ว</small>
            </div>
            <div v-else>
              <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <span class="small text-muted">
                  พบ <strong>{{ reorderReachedItems.length }}</strong> รายการที่คงเหลือต่ำกว่าหรือเท่ากับจุดสั่งซื้อ/ขั้นต่ำ (เลือกแล้ว {{ selectedReorderIds.length }} รายการ)
                </span>
                <div class="d-flex gap-2">
                  <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" @click="toggleSelectAllReorder">
                    {{ allReorderSelected ? 'ยกเลิกเลือกทั้งหมด' : 'เลือกทั้งหมด' }}
                  </button>
                  <button
                    type="button"
                    class="btn btn-sm btn-danger rounded-pill px-3 fw-bold"
                    :disabled="selectedReorderIds.length === 0"
                    @click="addSelectedReorderItems"
                  >
                    <i class="bi bi-plus-circle me-1"></i> เพิ่มรายการที่เลือกลงใบขอซื้อ ({{ selectedReorderIds.length }})
                  </button>
                </div>
              </div>
              <div class="table-responsive" style="max-height: 430px;">
                <table class="table table-hover align-middle small">
                  <thead class="table-light sticky-top">
                    <tr>
                      <th width="42" class="text-center">
                        <input type="checkbox" class="form-check-input" :checked="allReorderSelected" @change="toggleSelectAllReorder" />
                      </th>
                      <th>รหัส</th>
                      <th>รายการวัสดุ / ยา</th>
                      <th class="text-end">คงเหลือ</th>
                      <th class="text-end">จุดสั่งซื้อ / ขั้นต่ำ</th>
                      <th class="text-center" style="width: 140px;">จำนวนที่ขอซื้อ</th>
                      <th>หน่วยนับ</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="item in reorderReachedItems" :key="'ro-' + item.id">
                      <td class="text-center">
                        <input
                          type="checkbox"
                          class="form-check-input"
                          :value="item.id"
                          v-model="selectedReorderIds"
                          :disabled="isItemAlreadyAdded(item.id)"
                        />
                      </td>
                      <td class="fw-bold">{{ item.item_code }}</td>
                      <td>
                        <div class="fw-semibold text-dark">{{ item.item_name }}</div>
                        <span v-if="isItemAlreadyAdded(item.id)" class="badge bg-success-subtle text-success me-1">อยู่ในใบขอซื้อแล้ว</span>
                        <span v-if="Number(item.on_hand || 0) <= 0" class="badge bg-danger-subtle text-danger">สินค้าหมด</span>
                        <span v-else class="badge bg-warning-subtle text-warning-emphasis">ถึงจุดสั่งซื้อ</span>
                      </td>
                      <td class="text-end fw-bold" :class="Number(item.on_hand || 0) <= 0 ? 'text-danger' : 'text-warning-emphasis'">
                        {{ Number(item.on_hand || 0) }}
                      </td>
                      <td class="text-end fw-semibold text-primary">
                        {{ Math.max(Number(item.minimum_stock || 0), Number(item.reorder_point || 0)) }}
                      </td>
                      <td>
                        <input
                          type="number"
                          min="1"
                          class="form-control form-control-sm text-end"
                          v-model.number="reorderQtyMap[item.id]"
                        />
                      </td>
                      <td>{{ item.unit_name || 'ชิ้น' }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<script>
import axios from 'axios';
import Swal from 'sweetalert2';
import * as bootstrap from 'bootstrap';

export default {
  name: 'PRForm',
  props: {
    warehouseId: {
      type: [String, Number],
      default: ''
    }
  },
  data() {
    return {
      pr: {
        id: 0,
        pr_number: '',
        warehouse_id: '',
        request_date: new Date().toISOString().split('T')[0],
        requester_name: '',
        subject: '',
        department_name: '',
        requester_position: '',
        head_name: '',
        head_position: '',
        reason: '',
        status: 'DIR_APPROVED',
        items: []
      },
      warehouses: [],
      availableItems: [],
      searchItemQuery: '',
      loading: false,
      saving: false,
      itemModal: null,
      reorderModal: null,
      selectedReorderIds: [],
      reorderQtyMap: {},
      isEdit: false,

      // Print Modal
      showPrintModal: false
    };
  },
  computed: {
    canEdit() {
      // สามารถแก้ไขได้ตลอดสำหรับใบขอซื้อ
      return true;
    },
    currentWarehouseName() {
      if (this.pr.warehouse_name) return this.pr.warehouse_name;
      const w = this.warehouses.find(x => x.id == this.pr.warehouse_id);
      return w ? w.name : 'วัสดุและเวชภัณฑ์';
    },
    filteredItems() {
      if (!this.searchItemQuery) return this.availableItems;
      const q = this.searchItemQuery.toLowerCase();
      return this.availableItems.filter(i => 
        i.item_name.toLowerCase().includes(q) || 
        i.item_code.toLowerCase().includes(q)
      );
    },
    reorderReachedItems() {
      return this.availableItems.filter((i) => {
        const threshold = Math.max(Number(i.minimum_stock || 0), Number(i.reorder_point || 0));
        const onHand = Number(i.on_hand || 0);
        return onHand <= threshold;
      });
    },
    allReorderSelected() {
      const selectable = this.reorderReachedItems.filter((i) => !this.isItemAlreadyAdded(i.id));
      return selectable.length > 0 && selectable.every((i) => this.selectedReorderIds.includes(i.id));
    },
    totalEstimatedPrice() {
      return this.pr.items.reduce((sum, item) => sum + (item.qty_requested * item.estimated_price), 0);
    },
    alertClass() {
      switch (this.pr.status) {
        case 'PENDING': return 'alert-warning';
        case 'HEAD_APPROVED': return 'alert-info';
        case 'DIR_APPROVED': return 'alert-success';
        case 'HEAD_REJECTED':
        case 'DIR_REJECTED': return 'alert-danger';
        default: return 'alert-secondary';
      }
    },
    alertIcon() {
      switch (this.pr.status) {
        case 'PENDING': return 'bi-hourglass-split';
        case 'HEAD_APPROVED': return 'bi-check-circle';
        case 'DIR_APPROVED': return 'bi-check-circle-fill';
        case 'HEAD_REJECTED':
        case 'DIR_REJECTED': return 'bi-x-circle-fill';
        default: return 'bi-info-circle';
      }
    }
  },
  async mounted() {
    await this.fetchWarehouses();
    const targetWh = this.warehouseId || localStorage.getItem('selected_warehouse_id');
    if (targetWh) {
      this.pr.warehouse_id = parseInt(targetWh) || targetWh;
      await this.fetchItemsForWarehouse();
    }
    const prId = this.$route.query.id;
    if (prId) {
      this.isEdit = true;
      await this.fetchPR(prId);
    } else {
      await this.fetchUserProfile();
    }
  },
  methods: {
    async fetchUserProfile() {
      try {
        const res = await axios.get('/api-hosoffice/get_user_profile.php');
        if (res.data.status === 'success') {
          this.pr.requester_name = res.data.fullname || '';
          this.pr.department_name = res.data.department_group || res.data.department || '';
          this.pr.requester_position = res.data.position || '';
          this.pr.head_name = res.data.head_name || '';
          this.pr.head_position = res.data.head_position || '';
        }
      } catch (err) {
        console.error('Failed to load user profile', err);
      }
    },
    async fetchWarehouses() {
      try {
        const userId = localStorage.getItem('user_id') || '';
        const token = localStorage.getItem('user_token') || '';
        const config = token ? { headers: { Authorization: `Bearer ${token}` } } : {};
        const res = await axios.get(`/api-digital/inventory/warehouses.php?user_id=${userId}&is_admin=1`, config);
        if (res.data.status === 'success') {
          this.warehouses = res.data.data.filter(w => Number(w.active) === 1);
        }
      } catch (err) {
        console.error(err);
      }
    },
    async fetchPR(id) {
      try {
        const res = await axios.get(`/api-digital/inventory/pr_get.php?id=${id}`);
        if (res.data.status === 'success') {
          const data = res.data.data;
          data.request_date = data.request_date.split(' ')[0]; // extract YYYY-MM-DD
          // numeric parsing
          data.items.forEach(i => {
            i.qty_requested = Number(i.qty_requested);
            i.estimated_price = Number(i.estimated_price);
          });
          this.pr = data;
        } else {
          Swal.fire('Error', 'ไม่พบใบขอซื้อนี้', 'error');
          this.$router.push('/inventory-pr');
        }
      } catch (err) {
        Swal.fire('Error', 'เกิดข้อผิดพลาดในการโหลดข้อมูล', 'error');
      }
    },
    async fetchItemsForWarehouse() {
      if (!this.pr.warehouse_id) return;
      try {
        // Use the existing items.php
        const res = await axios.get(`/api-digital/inventory/items.php?warehouse_id=${this.pr.warehouse_id}`);
        if (res.data.status === 'success') {
          // For now, load all items. In a strict system, maybe filter by warehouse's categories.
          this.availableItems = res.data.data.filter(i => parseInt(i.active) === 1);
        }
      } catch (err) {
        console.error(err);
      }
    },
    async openItemModal() {
      if (!this.pr.warehouse_id) {
        Swal.fire('Warning', 'กรุณาเลือกคลังวัสดุก่อนเพิ่มรายการ', 'warning');
        return;
      }
      if (this.availableItems.length === 0) {
        await this.fetchItemsForWarehouse();
      }
      if (!this.itemModal) {
        this.itemModal = new bootstrap.Modal(document.getElementById('itemModal'));
      }
      this.searchItemQuery = '';
      this.itemModal.show();
    },
    async openReorderModal() {
      if (!this.pr.warehouse_id) {
        Swal.fire('Warning', 'กรุณาเลือกคลังวัสดุก่อนดึงรายการที่ถึงจุดสั่ง', 'warning');
        return;
      }
      await this.fetchItemsForWarehouse();
      const qtyMap = {};
      const selIds = [];
      for (const item of this.reorderReachedItems) {
        const threshold = Math.max(Number(item.minimum_stock || 0), Number(item.reorder_point || 0));
        const onHand = Number(item.on_hand || 0);
        const suggested = Math.max(1, Math.ceil(threshold * 2 - onHand));
        qtyMap[item.id] = suggested;
        if (!this.isItemAlreadyAdded(item.id)) {
          selIds.push(item.id);
        }
      }
      this.reorderQtyMap = qtyMap;
      this.selectedReorderIds = selIds;
      if (!this.reorderModal) {
        this.reorderModal = new bootstrap.Modal(document.getElementById('reorderModal'));
      }
      this.reorderModal.show();
    },
    toggleSelectAllReorder() {
      if (this.allReorderSelected) {
        this.selectedReorderIds = [];
      } else {
        this.selectedReorderIds = this.reorderReachedItems
          .filter((i) => !this.isItemAlreadyAdded(i.id))
          .map((i) => i.id);
      }
    },
    addSelectedReorderItems() {
      let added = 0;
      for (const item of this.reorderReachedItems) {
        if (!this.selectedReorderIds.includes(item.id) || this.isItemAlreadyAdded(item.id)) continue;
        const qty = Math.max(1, Number(this.reorderQtyMap[item.id] || 1));
        this.pr.items.push({
          item_id: item.id,
          item_code: item.item_code,
          item_name: item.item_name,
          unit_name: item.unit_name || 'ชิ้น',
          qty_requested: qty,
          estimated_price: Number(item.effective_unit_cost || item.standard_price || 0)
        });
        added++;
      }
      if (this.reorderModal) {
        this.reorderModal.hide();
      }
      if (added > 0) {
        Swal.fire({
          icon: 'success',
          title: `เพิ่ม ${added} รายการแล้ว`,
          timer: 1200,
          showConfirmButton: false
        });
      }
    },
    isItemAlreadyAdded(itemId) {
      return this.pr.items.some(i => i.item_id === itemId);
    },
    selectItem(item) {
      this.pr.items.push({
        item_id: item.id,
        item_code: item.item_code,
        item_name: item.item_name,
        unit_name: item.unit_name,
        qty_requested: 1,
        estimated_price: 0
      });
      // Optionally hide modal if single select is desired
      if (this.itemModal) {
        this.itemModal.hide();
      }
    },
    removeItem(index) {
      this.pr.items.splice(index, 1);
    },
    async savePR() {
      if (!this.pr.warehouse_id || !this.pr.requester_name) {
        Swal.fire('Warning', 'กรุณากรอกข้อมูลให้ครบถ้วน', 'warning');
        return;
      }
      if (this.pr.items.length === 0) {
        Swal.fire('Warning', 'กรุณาเพิ่มรายการวัสดุอย่างน้อย 1 รายการ', 'warning');
        return;
      }

      this.saving = true;
      try {
        const payload = {
          id: this.pr.id,
          warehouse_id: this.pr.warehouse_id,
          request_date: this.pr.request_date + ' 00:00:00',
          requester_name: this.pr.requester_name,
          subject: this.pr.subject || '',
          department_name: this.pr.department_name || '',
          requester_position: this.pr.requester_position || '',
          head_name: this.pr.head_name || '',
          head_position: this.pr.head_position || '',
          reason: this.pr.reason,
          items: this.pr.items
        };

        const res = await axios.post('/api-digital/inventory/pr_save.php', payload);
        
        if (res.data.status === 'success') {
          await Swal.fire({
            icon: 'success',
            title: 'สำเร็จ!',
            text: res.data.message,
            timer: 1500,
            showConfirmButton: false
          });
          this.$router.push('/inventory-pr');
        } else {
          Swal.fire('Error', res.data.message, 'error');
        }
      } catch (err) {
        console.error(err);
        Swal.fire('Error', 'เกิดข้อผิดพลาด', 'error');
      } finally {
        this.saving = false;
      }
    },
    async deleteThisPR() {
      if (!this.pr.id) return;
      const result = await Swal.fire({
        title: 'ยืนยันการลบใบขอซื้อ?',
        html: `คุณแน่ใจหรือไม่ว่าต้องการลบใบขอซื้อเลขที่ <strong class="text-danger">${this.pr.pr_number}</strong> ?<br><small class="text-muted">*รายการพัสดุในใบขอซื้อนี้จะถูกลบออกทั้งหมด</small>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '<i class="bi bi-trash-fill me-1"></i> ยืนยันลบ',
        cancelButtonText: 'ยกเลิก'
      });

      if (!result.isConfirmed) return;

      try {
        const res = await axios.post('/api-digital/inventory/pr_delete.php', { id: this.pr.id });
        if (res.data.status === 'success') {
          await Swal.fire({
            icon: 'success',
            title: 'ลบสำเร็จ!',
            text: res.data.message,
            timer: 1500,
            showConfirmButton: false
          });
          this.$router.push('/inventory-pr');
        } else {
          Swal.fire('ไม่สามารถลบได้', res.data.message, 'error');
        }
      } catch (err) {
        console.error('Delete PR error:', err);
        Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถลบใบขอซื้อได้ กรุณาลองใหม่อีกครั้ง', 'error');
      }
    },
    formatDate(dateString) {
      if (!dateString) return '-';
      const date = new Date(dateString);
      return date.toLocaleDateString('th-TH', {
        year: 'numeric', month: 'short', day: 'numeric'
      });
    },
    formatThaiDateFull(dateString) {
      if (!dateString) return '-';
      const dt = new Date(dateString);
      const thMonths = ['มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
      return `${dt.getDate()} ${thMonths[dt.getMonth()]} พ.ศ. ${dt.getFullYear() + 543}`;
    },
    thaiBahtText(amount) {
      if (!amount || isNaN(amount)) return 'ศูนย์บาทถ้วน';
      const numbers = ['ศูนย์', 'หนึ่ง', 'สอง', 'สาม', 'สี่', 'ห้า', 'หก', 'เจ็ด', 'แปด', 'เก้า'];
      const positions = ['', 'สิบ', 'ร้อย', 'พัน', 'หมื่น', 'แสน', 'ล้าน'];
      let [integerPart, decimalPart] = Number(amount).toFixed(2).split('.');
      let result = '';
      let len = integerPart.length;

      for (let i = 0; i < len; i++) {
        let digit = parseInt(integerPart[i]);
        let pos = len - i - 1;
        if (digit !== 0) {
          if (pos === 1 && digit === 1) result += '';
          else if (pos === 1 && digit === 2) result += 'ยี่';
          else if (pos === 0 && digit === 1 && len > 1 && integerPart[len - 2] !== '0') result += 'เอ็ด';
          else result += numbers[digit];
          result += positions[pos];
        }
      }
      result += 'บาท';
      if (decimalPart === '00') {
        result += 'ถ้วน';
      } else {
        let d1 = parseInt(decimalPart[0]);
        let d2 = parseInt(decimalPart[1]);
        if (d1 !== 0) {
          if (d1 === 1) result += 'สิบ';
          else if (d1 === 2) result += 'ยี่สิบ';
          else result += numbers[d1] + 'สิบ';
        }
        if (d2 !== 0) {
          if (d2 === 1 && d1 !== 0) result += 'เอ็ด';
          else result += numbers[d2];
        }
        result += 'สตางค์';
      }
      return result;
    },
    getStatusText(status) {
      switch (status) {
        case 'COMPLETED': return 'เปิด PO แล้ว';
        case 'REJECTED':
        case 'HEAD_REJECTED':
        case 'DIR_REJECTED': return 'ไม่อนุมัติ';
        default: return 'พร้อมพิมพ์ (เสนอ ผอ. เซ็น)';
      }
    },
    memoPurposeText(subject) {
      const s = (subject || '').trim();
      if (!s) return 'ขออนุมัติจัดซื้อพัสดุ';
      return s.startsWith('ขออนุมัติ') ? s : `ขออนุมัติ${s}`;
    },
    openPrintModal() {
      this.showPrintModal = true;
    },
    executePrint() {
      document.body.classList.add('printing-pr-doc');
      const cleanup = () => {
        document.body.classList.remove('printing-pr-doc');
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

<style>
@media print {
  @page {
    size: A4 portrait;
    margin: 0;
  }
  body.printing-pr-doc header,
  body.printing-pr-doc nav,
  body.printing-pr-doc .navbar,
  body.printing-pr-doc footer,
  body.printing-pr-doc .no-print,
  body.printing-pr-doc .modal-backdrop,
  body.printing-pr-doc .pr-modal-root .modal-header,
  body.printing-pr-doc .pr-modal-root .modal-footer,
  body.printing-pr-doc .pr-page-wrap > *:not(.pr-modal-root) {
    display: none !important;
  }
  body.printing-pr-doc,
  body.printing-pr-doc #app,
  body.printing-pr-doc .min-vh-100,
  body.printing-pr-doc .pr-page-wrap {
    height: 0 !important;
    min-height: 0 !important;
    max-height: 0 !important;
    padding: 0 !important;
    margin: 0 !important;
    overflow: visible !important;
    background: #fff !important;
  }
  body.printing-pr-doc .pr-modal-root {
    position: static !important;
    display: block !important;
    width: 100% !important;
    height: auto !important;
    overflow: visible !important;
  }
  body.printing-pr-doc .pr-modal-root .modal-dialog,
  body.printing-pr-doc .pr-modal-root .modal-content,
  body.printing-pr-doc .pr-modal-root .modal-body {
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
  body.printing-pr-doc {
    background: #fff !important;
  }
  body.printing-pr-doc * {
    visibility: hidden !important;
  }
  body.printing-pr-doc #printable-pr-area,
  body.printing-pr-doc #printable-pr-area * {
    visibility: visible !important;
  }
  body.printing-pr-doc #printable-pr-area {
    position: fixed !important;
    top: 0 !important;
    left: 0 !important;
    z-index: 99999 !important;
    width: 210mm !important;
    max-width: 210mm !important;
    min-height: auto !important;
    margin: 0 !important;
    padding: 2.5cm 2cm 2cm 3cm !important;
    box-sizing: border-box !important;
    box-shadow: none !important;
    border-radius: 0 !important;
    background: #fff !important;
  }
}
</style>
