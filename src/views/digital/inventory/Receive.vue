<template>
  <div class="page-container min-vh-100 bg-light py-4">
    <div class="container-fluid px-4 px-md-5">
      <!-- Header -->
      <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
              <li class="breadcrumb-item"><router-link to="/home-backoffice">หน้าหลัก</router-link></li>
              <li class="breadcrumb-item"><router-link to="/inventory-dashboard">Inventory Dashboard</router-link></li>
              <li class="breadcrumb-item active" aria-current="page">รับเข้าคลัง</li>
            </ol>
          </nav>
          <h2 class="fw-bold text-success mb-0">
            <i class="bi bi-box-arrow-in-down me-2"></i>บันทึกรับเข้าคลังวัสดุ (Stock In)
          </h2>
        </div>
        <div class="d-flex flex-wrap gap-2">
          <button v-if="isAdmin" type="button" class="btn btn-success fw-bold rounded-pill px-3 shadow-sm d-flex align-items-center gap-2" @click="openImportModal">
            <i class="bi bi-file-earmark-spreadsheet-fill fs-5"></i>
            <span>นำเข้า Excel / CSV</span>
          </button>
          <button type="button" class="btn btn-warning text-dark fw-bold rounded-pill px-3 shadow-sm d-flex align-items-center gap-2" @click="openAIDeliveryModal">
            <i class="bi bi-stars text-primary fs-5"></i>
            <span>AI สแกนอ่านใบส่งของ</span>
          </button>
          <button class="btn btn-outline-secondary rounded-pill fw-bold shadow-sm" @click="$router.go(-1)">
            <i class="bi bi-arrow-left me-2"></i>ย้อนกลับ
          </button>
          <button class="btn btn-primary rounded-pill fw-bold shadow-sm" @click="$router.push('/inventory-dashboard')">
            <i class="bi bi-grid-fill me-2"></i>Dashboard
          </button>
        </div>
      </div>

      <div class="row justify-content-center">
        <div class="col-lg-12">
          <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 p-md-5">
              <form @submit.prevent="submitTx">
                
                <!-- Section 1: ข้อมูลบิล / ใบสั่งซื้อ -->
                <div class="mb-4">
                  <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 border-bottom pb-2 gap-2">
                    <h5 class="fw-bold mb-0">1. ข้อมูลบิล / ใบสั่งซื้อ (เอกสารอ้างอิง)</h5>
                  </div>
                  <div class="row g-3">
                    <div class="col-md-3">
                      <label class="form-label">เลือกคลังวัสดุ <span class="text-danger">*</span></label>
                      <select class="form-select form-select-lg fw-bold text-primary" v-model="form.warehouse_id" @change="onWarehouseChange" required>
                        <option value="">-- กรุณาเลือกคลัง --</option>
                        <option v-for="w in warehouses" :key="w.id" :value="w.id">[{{ w.code }}] {{ w.name }}</option>
                      </select>
                    </div>
                    <div class="col-md-3">
                      <label class="form-label">วันที่รับเข้า <span class="text-danger">*</span></label>
                      <input type="datetime-local" class="form-control form-control-lg" v-model="form.receipt_date" required />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label">เลขที่บิล / ใบเสร็จ <span class="text-danger">*</span></label>
                      <input type="text" class="form-control form-control-lg" v-model="form.receipt_no" required placeholder="เช่น RC-690001" />
                    </div>
                    <div class="col-md-3">
                      <label class="form-label">เลขที่ Invoice</label>
                      <input type="text" class="form-control form-control-lg" v-model="form.invoice_no" placeholder="ถ้ามี" />
                    </div>
                    <div class="col-md-6">
                      <label class="form-label">แหล่งที่มา / ผู้จำหน่าย</label>
                      <select class="form-select" v-model="form.vendor_id">
                        <option value="">-- เลือกผู้จำหน่าย --</option>
                        <option v-for="v in vendors" :key="v.id" :value="v.id">{{ v.vendor_name }}</option>
                      </select>
                    </div>
                    <div class="col-md-3">
                      <label class="form-label">นำเข้าจากใบสั่งซื้อ (PO)</label>
                      <select class="form-select" v-model="form.po_id" @change="onPOSelect">
                        <option value="">-- ไม่ระบุ (รับอิสระ) --</option>
                        <option v-for="po in activePOs" :key="po.id" :value="po.id">
                          {{ po.po_number }} ({{ po.warehouse_name }})
                        </option>
                      </select>
                    </div>
                    <div class="col-md-9">
                      <label class="form-label">หมายเหตุ</label>
                      <input type="text" class="form-control" v-model="form.remark" placeholder="รายละเอียดเพิ่มเติม (ถ้ามี)" />
                    </div>

                    <!-- ไฟล์ใบส่งของที่แนบมา (จาก AI Scan) -->
                    <div v-if="form.attachment_url" class="col-12 mt-2">
                      <div class="alert alert-info border-0 rounded-4 py-2 px-3 d-flex align-items-center justify-content-between mb-0 shadow-xs">
                        <div class="d-flex align-items-center gap-2">
                          <i class="bi bi-file-earmark-check-fill text-primary fs-5"></i>
                          <div>
                            <span class="fw-bold text-dark">ไฟล์ใบส่งของแนบ (บันทึกไฟล์ไว้ในระบบเรียบร้อย):</span>
                            <span class="ms-1 text-primary fw-medium">{{ form.attachment_name || 'ใบส่งของ' }}</span>
                          </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                          <a :href="formatFileUrl(form.attachment_url)" target="_blank" class="btn btn-sm btn-white border rounded-pill shadow-xs">
                            <i class="bi bi-eye me-1"></i>ดูไฟล์เอกสาร
                          </a>
                          <button type="button" class="btn btn-sm btn-outline-danger border-0 rounded-circle" @click="form.attachment_url = ''; form.attachment_name = ''" title="ยกเลิกไฟล์แนบ">
                            <i class="bi bi-x-lg"></i>
                          </button>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Section 2: เพิ่มรายการวัสดุ -->
                <div class="mb-4 bg-light p-3 rounded-3" :class="{'opacity-50 pointer-events-none': !form.warehouse_id}">
                  <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 border-bottom pb-2 gap-2">
                    <h5 class="fw-bold mb-0">2. ค้นหาและระบุรายการวัสดุเข้าคลัง</h5>
                  </div>
                  <div class="row g-2 align-items-end">
                    <div class="col-md-3 position-relative" ref="searchDropdownContainer">
                      <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label mb-0">ค้นหารหัส/ชื่อวัสดุ</label>
                        <button
                          type="button"
                          class="btn btn-link btn-sm p-0 text-decoration-none fw-bold text-success"
                          style="font-size: 0.78rem;"
                          @click="startNewItem"
                          :disabled="!form.warehouse_id"
                        >
                          <i class="bi bi-plus-circle-fill me-1"></i>เพิ่มพัสดุใหม่
                        </button>
                      </div>
                      <input 
                        type="text" 
                        class="form-control" 
                        v-model="searchQuery" 
                        @focus="isDropdownOpen = true"
                        placeholder="พิมพ์เพื่อค้นหา..."
                        :disabled="!form.warehouse_id"
                      />
                      <div 
                        v-if="isDropdownOpen && form.warehouse_id" 
                        class="position-absolute w-100 bg-white border rounded shadow mt-1" 
                        style="max-height: 260px; overflow-y: auto; z-index: 1050;"
                      >
                        <div class="d-flex justify-content-between align-items-center p-2 border-bottom bg-light gap-1">
                          <button type="button" class="btn btn-sm btn-success text-nowrap" @click="startNewItem">
                            <i class="bi bi-plus-circle me-1"></i>ลงทะเบียนพัสดุใหม่{{ searchQuery.trim() ? `: "${searchQuery.trim()}"` : '' }}
                          </button>
                          <button type="button" class="btn btn-sm btn-outline-secondary" @click="isDropdownOpen = false">ปิด</button>
                        </div>
                        <div v-if="filteredItems.length === 0" class="p-2 text-muted text-center small">ไม่พบข้อมูลในคลังนี้ (กดปุ่มสีเขียวด้านบนเพื่อเพิ่มพัสดุใหม่)</div>
                        <div 
                          v-for="m in filteredItems" 
                          :key="m.id" 
                          class="p-2 border-bottom dropdown-item-custom"
                          @click="selectItem(m)"
                        >
                          [{{ m.item_code }}] {{ m.item_name }} <span class="badge bg-info text-dark" v-if="m.lot_control">Lot</span>
                        </div>
                      </div>
                    </div>
                    <div class="col-md-2">
                      <label class="form-label mb-1">เลข Lot <span class="text-danger" v-if="currentItem.lot_control">*</span></label>
                      <input type="text" class="form-control" v-model="currentItem.lot_number" placeholder="Lot Number" :disabled="!currentItem.item_id && !currentItem.isNewItem" />
                    </div>
                    <div class="col-md-2">
                      <label class="form-label mb-1">วันหมดอายุ (Expiry) <span class="text-danger" v-if="currentItem.expiry_control">*</span></label>
                      <input type="date" class="form-control" v-model="currentItem.expiry_date" :disabled="!currentItem.item_id && !currentItem.isNewItem" />
                    </div>
                    <div class="col-md-2">
                      <label class="form-label mb-1">ราคา/หน่วย (บ.)</label>
                      <input type="number" step="any" class="form-control" v-model.number="currentItem.unit_cost" min="0" placeholder="0.00" :disabled="!currentItem.item_id && !currentItem.isNewItem" />
                    </div>
                    <div class="col-md-2">
                      <label class="form-label mb-1">จำนวนที่รับเข้า</label>
                      <div class="input-group">
                        <input type="number" step="1" class="form-control" v-model.number="currentItem.qty" min="1" @change="currentItem.qty = Math.max(1, Math.round(Number(currentItem.qty) || 1))" :disabled="!currentItem.item_id && !currentItem.isNewItem" />
                        <span class="input-group-text">{{ currentItem.unit_name || 'หน่วย' }}</span>
                      </div>
                    </div>
                    <div class="col-md-1">
                      <button type="button" class="btn btn-primary w-100" @click="addItem" :disabled="(!currentItem.item_id && !currentItem.isNewItem) || currentItem.qty <= 0">
                        เพิ่ม
                      </button>
                    </div>
                  </div>
                </div>

                <!-- Section 3: รายการที่เลือก -->
                <div class="mb-4" v-if="selectedItems.length > 0">
                  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 border-bottom pb-2">
                    <h5 class="fw-bold mb-0">3. รายการวัสดุที่เตรียมรับเข้า</h5>
                    <div
                      v-if="selectedItems.some((it) => !it.item_id)"
                      class="d-flex align-items-center gap-2 bg-light px-2 py-1 rounded border"
                    >
                      <span class="small fw-semibold text-secondary text-nowrap">กำหนดประเภทให้พัสดุใหม่ทั้งหมด:</span>
                      <select
                        class="form-select form-select-sm"
                        style="width: auto; min-width: 170px"
                        @change="applyBulkNewItemType($event.target.value)"
                      >
                        <option value="">-- เลือกประเภท --</option>
                        <option v-for="t in itemTypes" :key="'btp-' + t.id" :value="t.id">
                          {{ t.code ? `[${t.code}] ` : '' }}{{ t.name }}
                        </option>
                      </select>
                    </div>
                  </div>
                  <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                      <thead class="table-light">
                        <tr>
                          <th>ลำดับ</th>
                          <th>รหัสวัสดุ</th>
                          <th>ชื่อวัสดุ</th>
                          <th>Lot / Expiry</th>
                          <th class="text-end">ราคา/หน่วย</th>
                          <th class="text-end">จำนวนรับ</th>
                          <th>หน่วยนับ</th>
                          <th class="text-end">รวมเป็นเงิน</th>
                          <th class="text-center">ลบ</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr v-for="(item, index) in selectedItems" :key="index">
                          <td>{{ index + 1 }}</td>
                          <td>
                            <span v-if="item.item_code" class="badge bg-light text-dark border">{{ item.item_code }}</span>
                            <span v-else class="text-muted small">-</span>
                          </td>
                          <td>
                            <div class="fw-bold">
                              {{ item.item_name }}
                              <span v-if="!item.item_id" class="badge bg-success-subtle text-success border border-success-subtle ms-1">พัสดุใหม่</span>
                            </div>
                            <div v-if="!item.item_id" class="d-flex flex-wrap gap-1 mt-1">
                              <select
                                class="form-select form-select-sm"
                                style="max-width: 170px; font-size: 0.78rem"
                                v-model="item.category_id"
                                @change="onRowCategoryChange(item)"
                              >
                                <option value="">-- หมวดหมู่ --</option>
                                <option v-for="c in categories" :key="'rcat-' + c.id" :value="c.id">
                                  {{ c.name }}
                                </option>
                              </select>
                              <select
                                class="form-select form-select-sm"
                                :class="!item.item_type_id ? 'border-warning' : ''"
                                style="max-width: 190px; font-size: 0.78rem"
                                v-model="item.item_type_id"
                                @change="onRowItemTypeChange(item)"
                              >
                                <option value="">-- เลือกประเภทพัสดุ --</option>
                                <option v-for="t in itemTypes" :key="'rtp-' + t.id" :value="t.id">
                                  {{ t.code ? `[${t.code}] ` : '' }}{{ t.name }}
                                </option>
                              </select>
                            </div>
                            <small v-if="item.qty_remaining" class="text-info">
                              <i class="bi bi-file-earmark-text me-1"></i>ค้างรับตาม PO: {{ item.qty_remaining }} {{ item.unit_name }}
                            </small>
                          </td>
                          <td style="min-width: 190px;">
                            <div class="d-flex flex-column gap-1">
                              <input
                                type="text"
                                class="form-control form-control-sm"
                                v-model="item.lot_number"
                                placeholder="เลข Lot (ถ้ามี)"
                              />
                              <input
                                type="date"
                                class="form-control form-control-sm"
                                v-model="item.expiry_date"
                                title="วันหมดอายุ (Expiry)"
                              />
                            </div>
                          </td>
                          <td style="width: 145px;">
                            <input
                              type="number"
                              step="any"
                              min="0"
                              class="form-control form-control-sm text-end text-primary fw-bold"
                              v-model.number="item.unit_cost"
                            />
                            <div v-if="form.vat_mode === 'excl7'" class="text-muted text-end mt-1" style="font-size: 0.72rem;">
                              รวม VAT: {{ formatCurrency((Number(item.unit_cost) || 0) * 1.07) }}
                            </div>
                          </td>
                          <td style="width: 120px;">
                            <input
                              type="number"
                              step="1"
                              min="0"
                              class="form-control form-control-sm text-end fw-bold text-success"
                              v-model.number="item.qty"
                              @change="item.qty = Math.max(0, Math.round(Number(item.qty) || 0))"
                            />
                            <span v-if="item.qty <= 0" class="badge bg-secondary-subtle text-secondary mt-1 d-block">สร้างเฉพาะทะเบียน</span>
                          </td>
                          <td>{{ item.unit_name || 'หน่วย' }}</td>
                          <td class="text-end fw-bold">{{ formatCurrency((Number(item.unit_cost) || 0) * (Number(item.qty) || 0)) }}</td>
                          <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-danger" @click="removeItem(index)">
                              <i class="bi bi-trash"></i>
                            </button>
                          </td>
                        </tr>
                      </tbody>
                      <tfoot>
                        <tr class="table-light">
                          <td colspan="5" :rowspan="form.vat_mode === 'excl7' ? 3 : 1" class="align-middle ps-3">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                              <span class="small fw-bold text-secondary">
                                <i class="bi bi-receipt me-1"></i>การคิดภาษี (VAT):
                              </span>
                              <div class="btn-group btn-group-sm" role="group">
                                <button
                                  type="button"
                                  class="btn"
                                  :class="form.vat_mode === 'none' ? 'btn-dark fw-semibold' : 'btn-outline-secondary bg-white'"
                                  @click="form.vat_mode = 'none'"
                                >
                                  ไม่มี VAT / ราคารวม VAT แล้ว
                                </button>
                                <button
                                  type="button"
                                  class="btn"
                                  :class="form.vat_mode === 'excl7' ? 'btn-primary fw-semibold' : 'btn-outline-secondary bg-white'"
                                  @click="form.vat_mode = 'excl7'"
                                >
                                  + VAT 7% ท้ายบิล (ราคายังไม่รวม VAT)
                                </button>
                              </div>
                              <button
                                v-if="form.vat_mode === 'excl7'"
                                type="button"
                                class="btn btn-sm btn-outline-success rounded-pill px-3 bg-white"
                                @click="applyVatToUnitCosts"
                                title="คูณ 1.07 เข้าช่องราคา/หน่วยโดยตรง แล้วสลับเป็นโหมดราคารวม VAT แล้ว"
                              >
                                <i class="bi bi-calculator me-1"></i>แปลงช่องราคาเป็นรวม VAT 7%
                              </button>
                            </div>
                            <div v-if="form.vat_mode === 'excl7'" class="text-muted mt-1" style="font-size: 0.76rem;">
                              * ตอนบันทึกเข้าคลัง ระบบจะบันทึกต้นทุนต่อหน่วยแบบรวม VAT 7% เข้า Stock Card ให้อัตโนมัติ เพื่อให้มูลค่าคลังตรงกับยอดจ่ายตามใบกำกับภาษี
                            </div>
                          </td>
                          <template v-if="form.vat_mode === 'excl7'">
                            <td colspan="2" class="text-end text-secondary fw-semibold">รวมเงินก่อนภาษี (Sub Total)</td>
                            <td class="text-end fw-bold">{{ formatCurrency(subTotalAmount) }} ฿</td>
                            <td></td>
                          </template>
                          <template v-else>
                            <td colspan="2" class="text-end fw-bold">มูลค่ารวมทั้งสิ้น</td>
                            <td class="text-end text-danger fw-bold fs-5">{{ formatCurrency(totalAmount) }} ฿</td>
                            <td></td>
                          </template>
                        </tr>
                        <tr v-if="form.vat_mode === 'excl7'" class="table-light">
                          <td colspan="2" class="text-end text-secondary fw-semibold">ภาษีมูลค่าเพิ่ม (VAT 7%)</td>
                          <td class="text-end fw-bold text-primary">{{ formatCurrency(vatAmount) }} ฿</td>
                          <td></td>
                        </tr>
                        <tr v-if="form.vat_mode === 'excl7'" class="table-light fw-bold">
                          <td colspan="2" class="text-end">มูลค่ารวมสุทธิเข้าคลัง (Grand Total)</td>
                          <td class="text-end text-danger fs-5">{{ formatCurrency(totalAmount) }} ฿</td>
                          <td></td>
                        </tr>
                      </tfoot>
                    </table>
                  </div>
                </div>

                <!-- Submit -->
                <div class="d-flex justify-content-end mt-4 border-top pt-4">
                  <button type="button" class="btn btn-light rounded-pill px-4 me-2" @click="resetAll">ล้างข้อมูล</button>
                  <button type="submit" class="btn btn-success rounded-pill px-5 fw-bold" :disabled="isSubmitting || selectedItems.length === 0">
                    <span v-if="isSubmitting" class="spinner-border spinner-border-sm me-2"></span> ยืนยันบันทึกรับเข้าคลัง
                  </button>
                </div>

              </form>
            </div>
          </div>
        </div>

        <!-- ประวัติการรับเข้าคลัง -->
        <div class="col-12 mt-4">
          <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-white border-bottom p-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
              <div class="d-flex align-items-center gap-2">
                <i class="bi bi-clock-history text-success fs-5"></i>
                <h5 class="fw-bold mb-0">ประวัติการรับเข้าคลัง (Stock In History)</h5>
                <span class="badge bg-success-subtle text-success border rounded-pill">{{ receiptHistory.length }} ใบ</span>
              </div>
              <div class="d-flex flex-wrap align-items-center gap-2">
                <select
                  class="form-select form-select-sm"
                  style="width: auto; min-width: 150px;"
                  v-model="receiptHistoryItemTypeId"
                  @change="fetchReceiptsHistory"
                >
                  <option value="">ทุกประเภทพัสดุ</option>
                  <option v-for="t in itemTypes" :key="'rh-type-' + t.id" :value="String(t.id)">
                    {{ t.code ? `[${t.code}] ` : '' }}{{ t.name }}
                  </option>
                </select>
                <select
                  class="form-select form-select-sm"
                  style="width: auto;"
                  v-model="receiptHistoryMonth"
                  @change="fetchReceiptsHistory"
                >
                  <option value="">ทุกเดือน</option>
                  <option v-for="(mName, mIdx) in thaiMonthNames" :key="'rh-m-' + mIdx" :value="String(mIdx + 1)">
                    {{ mName }}
                  </option>
                </select>
                <select
                  class="form-select form-select-sm"
                  style="width: auto;"
                  v-model="receiptHistoryYear"
                  @change="fetchReceiptsHistory"
                >
                  <option value="">ทุกปี</option>
                  <option v-for="yr in receiptHistoryYearOptions" :key="'rh-y-' + yr" :value="String(yr)">
                    พ.ศ. {{ yr + 543 }}
                  </option>
                </select>
                <div class="input-group input-group-sm" style="width: 240px;">
                  <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                  <input
                    type="text"
                    class="form-control"
                    v-model="receiptHistorySearch"
                    placeholder="ค้นหาเลขที่บิล / Invoice / ผู้จำหน่าย..."
                    @keyup.enter="fetchReceiptsHistory"
                  />
                  <button
                    v-if="receiptHistorySearch"
                    type="button"
                    class="btn btn-outline-secondary"
                    @click="receiptHistorySearch = ''; fetchReceiptsHistory()"
                  >
                    <i class="bi bi-x"></i>
                  </button>
                </div>
                <button
                  type="button"
                  class="btn btn-sm btn-outline-secondary rounded-pill px-3"
                  @click="fetchReceiptsHistory"
                  :disabled="loadingReceipts"
                >
                  <i class="bi bi-arrow-clockwise me-1"></i>รีเฟรช
                </button>
              </div>
            </div>
            <!-- สรุปยอดรับเข้าแยกตามประเภทพัสดุ -->
            <div v-if="receiptTypeSummary.length > 0" class="px-4 py-2 bg-light border-bottom d-flex flex-wrap align-items-center gap-2">
              <span class="small fw-bold text-secondary me-1">
                <i class="bi bi-pie-chart-fill text-success me-1"></i>สรุปตามประเภท:
              </span>
              <button
                v-for="ts in receiptTypeSummary"
                :key="'ts-' + ts.item_type_id"
                type="button"
                class="btn btn-sm rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1"
                :class="String(receiptHistoryItemTypeId) === String(ts.item_type_id) ? 'btn-success shadow-xs' : 'btn-white bg-white border text-dark'"
                style="font-size: 0.78rem;"
                @click="toggleReceiptTypeFilter(ts.item_type_id)"
              >
                <span class="fw-semibold">{{ ts.item_type_code ? `[${ts.item_type_code}] ` : '' }}{{ ts.item_type_name }}:</span>
                <span class="fw-bold" :class="String(receiptHistoryItemTypeId) === String(ts.item_type_id) ? 'text-white' : 'text-success'">
                  {{ formatCurrency(ts.total_amount) }} บ.
                </span>
                <span class="opacity-75">({{ ts.item_count }} รายการ)</span>
              </button>
              <span class="ms-auto badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2" style="font-size: 0.8rem;">
                รวมทั้งหมด: {{ formatCurrency(receiptTypeSummaryTotal) }} บาท
              </span>
            </div>
            <div class="card-body p-0">
              <div v-if="loadingReceipts" class="text-center py-4 text-muted">
                <div class="spinner-border spinner-border-sm text-success me-2"></div>กำลังโหลดประวัติการรับเข้า...
              </div>
              <div v-else class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="ps-4">วันที่รับเข้า</th>
                      <th>เลขที่บิล</th>
                      <th>Invoice</th>
                      <th>ผู้จำหน่าย / แหล่งที่มา</th>
                      <th class="text-center">จำนวนรายการ</th>
                      <th class="text-end">มูลค่ารวม (บาท)</th>
                      <th>ผู้ทำรายการ</th>
                      <th class="text-center">เอกสารแนบ</th>
                      <th class="text-center pe-4">รายละเอียด</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-if="paginatedReceipts.length === 0">
                      <td colspan="9" class="text-center py-4 text-muted">ไม่พบประวัติการรับเข้าในคลังนี้</td>
                    </tr>
                    <tr v-for="rc in paginatedReceipts" :key="'rc-' + rc.id">
                      <td class="ps-4 small text-nowrap">{{ formatReceiptDate(rc.receipt_date) }}</td>
                      <td>
                        <span class="fw-bold text-primary">{{ rc.receipt_no }}</span>
                      </td>
                      <td class="small">{{ rc.invoice_no || '-' }}</td>
                      <td class="small">{{ rc.vendor_name || '-' }}</td>
                      <td class="text-center">
                        <span class="badge bg-secondary-subtle text-dark border rounded-pill">{{ rc.item_count }} รายการ</span>
                      </td>
                      <td class="text-end fw-bold text-success">
                        <div>{{ formatCurrency(rc.total_amount) }}</div>
                        <small
                          v-if="receiptHistoryItemTypeId && Number(rc.bill_total_amount) !== Number(rc.total_amount)"
                          class="text-muted fw-normal"
                          style="font-size: 0.72rem;"
                        >
                          ทั้งบิล {{ formatCurrency(rc.bill_total_amount) }}
                        </small>
                      </td>
                      <td class="small">{{ rc.receiver_name || '-' }}</td>
                      <td class="text-center">
                        <a
                          v-if="rc.attachment_url"
                          :href="formatFileUrl(rc.attachment_url)"
                          target="_blank"
                          class="btn btn-xs btn-outline-info rounded-pill px-2 py-0"
                          style="font-size: 0.75rem;"
                          :title="rc.attachment_name || 'ดูเอกสารแนบ'"
                        >
                          <i class="bi bi-paperclip me-1"></i>ดูไฟล์
                        </a>
                        <span v-else class="text-muted small">-</span>
                      </td>
                      <td class="text-center pe-4">
                        <div class="d-inline-flex gap-1">
                          <button
                            type="button"
                            class="btn btn-sm btn-outline-warning text-dark rounded-pill px-2"
                            @click="editReceiptDate(rc)"
                            title="แก้ไขวันที่รับเข้า"
                          >
                            <i class="bi bi-calendar-event me-1"></i>แก้วันที่
                          </button>
                          <button
                            type="button"
                            class="btn btn-sm btn-outline-success rounded-pill px-2"
                            @click="viewReceiptDetail(rc.id, true)"
                            title="แก้ไขรายการรับเข้า"
                          >
                            <i class="bi bi-pencil-square me-1"></i>แก้ไข
                          </button>
                          <button
                            type="button"
                            class="btn btn-sm btn-outline-primary rounded-pill px-3"
                            @click="viewReceiptDetail(rc.id, false)"
                          >
                            <i class="bi bi-eye me-1"></i>ดูรายการ
                          </button>
                          <button
                            type="button"
                            class="btn btn-sm btn-outline-danger rounded-pill px-2"
                            @click="deleteReceipt(rc)"
                            title="ยกเลิก/ลบใบรับเข้านี้และปรับลดสต๊อก"
                          >
                            <i class="bi bi-trash me-1"></i>ยกเลิก
                          </button>
                        </div>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
            <div
              v-if="!loadingReceipts && receiptHistory.length > receiptHistoryPageSize"
              class="card-footer bg-white border-top d-flex flex-wrap align-items-center justify-content-between gap-2 px-4 py-2"
            >
              <small class="text-muted">
                แสดง {{ (receiptHistoryPage - 1) * receiptHistoryPageSize + 1 }}–{{ Math.min(receiptHistory.length, receiptHistoryPage * receiptHistoryPageSize) }} จาก {{ receiptHistory.length }} ใบ
              </small>
              <div class="btn-group btn-group-sm">
                <button
                  type="button"
                  class="btn btn-outline-secondary"
                  :disabled="receiptHistoryPage <= 1"
                  @click="receiptHistoryPage--"
                >
                  ก่อนหน้า
                </button>
                <button type="button" class="btn btn-light disabled fw-bold">
                  {{ receiptHistoryPage }} / {{ Math.ceil(receiptHistory.length / receiptHistoryPageSize) }}
                </button>
                <button
                  type="button"
                  class="btn btn-outline-secondary"
                  :disabled="receiptHistoryPage >= Math.ceil(receiptHistory.length / receiptHistoryPageSize)"
                  @click="receiptHistoryPage++"
                >
                  ถัดไป
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Receipt Detail / Edit Modal -->
    <div v-if="showReceiptDetailModal" class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.55); z-index: 1065;">
      <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header text-white py-3 px-4 border-0" :class="isEditingReceipt ? 'bg-warning text-dark' : 'bg-success'">
            <div>
              <h5 class="modal-title fw-bold mb-0">
                <i :class="isEditingReceipt ? 'bi bi-pencil-square me-2' : 'bi bi-receipt me-2'"></i>
                {{ isEditingReceipt ? 'แก้ไขใบรับเข้า:' : 'รายละเอียดใบรับเข้า:' }} {{ activeReceiptDetail?.receipt_no }}
              </h5>
              <small class="opacity-75">
                วันที่รับ: {{ formatReceiptDate(activeReceiptDetail?.receipt_date) }}
                <span v-if="activeReceiptDetail?.invoice_no"> • Invoice: {{ activeReceiptDetail.invoice_no }}</span>
                <span v-if="activeReceiptDetail?.vendor_name"> • ผู้จำหน่าย: {{ activeReceiptDetail.vendor_name }}</span>
              </small>
            </div>
            <button type="button" class="btn-close" :class="isEditingReceipt ? '' : 'btn-close-white'" @click="showReceiptDetailModal = false; isEditingReceipt = false;"></button>
          </div>
          <div class="modal-body p-4">
            <div v-if="loadingReceiptDetail" class="text-center py-5 text-muted">
              <div class="spinner-border text-success mb-2"></div>
              <div>กำลังโหลดรายการวัสดุ...</div>
            </div>
            <div v-else-if="activeReceiptDetail">
              <!-- Edit Mode -->
              <template v-if="isEditingReceipt">
                <div class="row g-3 mb-3 p-3 bg-light rounded-3 border">
                  <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">วันที่รับเข้า</label>
                    <input type="datetime-local" class="form-control form-control-sm" v-model="editReceiptForm.receipt_date" />
                  </div>
                  <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">เลขที่ Invoice</label>
                    <input type="text" class="form-control form-control-sm" v-model="editReceiptForm.invoice_no" placeholder="ถ้ามี" />
                  </div>
                  <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">ผู้จำหน่าย / แหล่งที่มา</label>
                    <select class="form-select form-select-sm" v-model="editReceiptForm.vendor_id">
                      <option value="">-- ไม่ระบุ --</option>
                      <option v-for="v in vendors" :key="'ev-' + v.id" :value="String(v.id)">{{ v.vendor_name }}</option>
                    </select>
                  </div>
                  <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">หมายเหตุ</label>
                    <input type="text" class="form-control form-control-sm" v-model="editReceiptForm.remark" />
                  </div>
                </div>

                <div class="table-responsive">
                  <table class="table table-bordered table-sm align-middle mb-2">
                    <thead class="table-light">
                      <tr>
                        <th class="text-center" style="width: 45px;">#</th>
                        <th style="width: 100px;">รหัส</th>
                        <th>รายการวัสดุ</th>
                        <th style="width: 130px;">Lot</th>
                        <th style="width: 145px;">วันหมดอายุ</th>
                        <th class="text-end" style="width: 120px;">ราคา/หน่วย</th>
                        <th class="text-end" style="width: 100px;">จำนวน</th>
                        <th class="text-center" style="width: 75px;">หน่วย</th>
                        <th class="text-end" style="width: 120px;">รวมเป็นเงิน</th>
                        <th class="text-center" style="width: 55px;">ลบ</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(it, idx) in editReceiptForm.items" :key="'erc-' + idx">
                        <td class="text-center text-muted">{{ idx + 1 }}</td>
                        <td class="small font-monospace">{{ it.item_code || '-' }}</td>
                        <td>
                          <select
                            class="form-select form-select-sm"
                            v-model="it.item_id"
                            @change="onEditReceiptItemChange(it)"
                            style="min-width: 220px;"
                          >
                            <option v-if="!items.some(m => String(m.id) === String(it.item_id))" :value="String(it.item_id)">
                              [{{ it.item_code || '-' }}] {{ it.item_name }}
                            </option>
                            <option v-for="m in items" :key="'eropt-' + m.id" :value="String(m.id)">
                              [{{ m.item_code || '-' }}] {{ m.item_name }}
                            </option>
                          </select>
                        </td>
                        <td>
                          <input type="text" class="form-control form-control-sm" v-model="it.lot_number" placeholder="Lot" />
                        </td>
                        <td>
                          <input type="date" class="form-control form-control-sm" v-model="it.expiry_date" />
                        </td>
                        <td>
                          <input type="number" step="any" min="0" class="form-control form-control-sm text-end" v-model.number="it.unit_cost" />
                        </td>
                        <td>
                          <input type="number" step="1" min="1" class="form-control form-control-sm text-end fw-bold" v-model.number="it.qty" />
                        </td>
                        <td class="text-center small">{{ it.unit_name || 'หน่วย' }}</td>
                        <td class="text-end fw-bold">{{ formatCurrency((Number(it.qty) || 0) * (Number(it.unit_cost) || 0)) }}</td>
                        <td class="text-center">
                          <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" @click="removeEditReceiptItem(idx)" title="ลบรายการนี้">
                            <i class="bi bi-trash"></i>
                          </button>
                        </td>
                      </tr>
                    </tbody>
                    <tfoot class="table-light fw-bold">
                      <tr>
                        <td colspan="8" class="text-end">มูลค่ารวมทั้งสิ้น</td>
                        <td class="text-end text-danger">{{ formatCurrency(editReceiptTotal) }} ฿</td>
                        <td></td>
                      </tr>
                    </tfoot>
                  </table>
                </div>

                <!-- Add Item to Receipt -->
                <div class="d-flex flex-wrap align-items-center gap-2 mt-2 p-2 bg-light rounded border">
                  <span class="small fw-bold text-secondary"><i class="bi bi-plus-circle me-1"></i>เพิ่มพัสดุเข้าบิลนี้:</span>
                  <select class="form-select form-select-sm" style="max-width: 360px;" v-model="editAddItemId">
                    <option value="">-- เลือกรายการพัสดุ --</option>
                    <option v-for="m in items" :key="'eadd-' + m.id" :value="String(m.id)">
                      [{{ m.item_code }}] {{ m.item_name }} ({{ m.unit_name || 'หน่วย' }})
                    </option>
                  </select>
                  <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" @click="addEditReceiptItem" :disabled="!editAddItemId">
                    <i class="bi bi-plus-lg me-1"></i>เพิ่ม
                  </button>
                </div>
              </template>

              <!-- View Mode -->
              <template v-else>
                <div v-if="activeReceiptDetail.remark" class="alert alert-light border small mb-3">
                  <strong>หมายเหตุ:</strong> {{ activeReceiptDetail.remark }}
                </div>
                <div class="table-responsive">
                  <table class="table table-bordered table-sm align-middle mb-0">
                    <thead class="table-light">
                      <tr>
                        <th class="text-center" style="width: 50px;">#</th>
                        <th style="width: 110px;">รหัส</th>
                        <th>รายการวัสดุ</th>
                        <th>Lot</th>
                        <th>วันหมดอายุ</th>
                        <th class="text-end">ราคา/หน่วย</th>
                        <th class="text-end">จำนวน</th>
                        <th class="text-center">หน่วย</th>
                        <th class="text-end">รวมเป็นเงิน</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(it, idx) in (activeReceiptDetail.items || [])" :key="'rcd-' + idx">
                        <td class="text-center text-muted">{{ idx + 1 }}</td>
                        <td class="small">{{ it.item_code || '-' }}</td>
                        <td class="fw-semibold">{{ it.item_name || '-' }}</td>
                        <td class="small">{{ it.lot_number || '-' }}</td>
                        <td class="small">{{ it.expiry_date || '-' }}</td>
                        <td class="text-end">{{ formatCurrency(it.unit_cost) }}</td>
                        <td class="text-end fw-bold text-success">{{ Number(it.qty || 0).toLocaleString() }}</td>
                        <td class="text-center small">{{ it.unit_name || 'หน่วย' }}</td>
                        <td class="text-end fw-bold">{{ formatCurrency(it.total_price) }}</td>
                      </tr>
                    </tbody>
                    <tfoot class="table-light fw-bold">
                      <tr>
                        <td colspan="8" class="text-end">มูลค่ารวมทั้งสิ้น</td>
                        <td class="text-end text-danger">{{ formatCurrency(activeReceiptDetail.total_amount) }} ฿</td>
                      </tr>
                    </tfoot>
                  </table>
                </div>
              </template>
            </div>
          </div>
          <div class="modal-footer border-top px-4 py-2">
            <a
              v-if="activeReceiptDetail?.attachment_url"
              :href="formatFileUrl(activeReceiptDetail.attachment_url)"
              target="_blank"
              class="btn btn-outline-info btn-sm rounded-pill px-3 me-auto"
            >
              <i class="bi bi-paperclip me-1"></i>เปิดไฟล์ใบส่งของแนบ
            </a>
            <template v-if="isEditingReceipt">
              <button type="button" class="btn btn-light border btn-sm rounded-pill px-4" @click="cancelEditReceipt" :disabled="savingReceiptEdit">ยกเลิก</button>
              <button type="button" class="btn btn-warning btn-sm rounded-pill px-4 fw-bold" @click="saveEditedReceipt" :disabled="savingReceiptEdit">
                <span v-if="savingReceiptEdit" class="spinner-border spinner-border-sm me-1"></span>
                <i v-else class="bi bi-save me-1"></i>บันทึกการแก้ไข
              </button>
            </template>
            <template v-else>
              <button type="button" class="btn btn-outline-success btn-sm rounded-pill px-3" @click="startEditReceipt" v-if="activeReceiptDetail">
                <i class="bi bi-pencil-square me-1"></i>แก้ไขรายการรับเข้า
              </button>
              <button type="button" class="btn btn-secondary btn-sm rounded-pill px-4" @click="showReceiptDetailModal = false">ปิด</button>
            </template>
          </div>
        </div>
      </div>
    </div>

    <!-- ========================================== -->
    <!-- New Item Registration Modal                -->
    <!-- ========================================== -->
    <div v-if="showNewItemModal" class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.55); z-index: 1060;">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
          <div class="modal-header bg-success text-white py-3 px-4 border-0">
            <h5 class="modal-title fw-bold mb-0">
              <i class="bi bi-plus-circle-fill me-2"></i>ลงทะเบียนพัสดุใหม่เข้าคลังอัตโนมัติ
            </h5>
            <button type="button" class="btn-close btn-close-white" @click="closeNewItemModal"></button>
          </div>
          <div class="modal-body p-4">
            <div class="row g-3">
              <div class="col-md-8">
                <label class="form-label fw-bold mb-1">ชื่อพัสดุใหม่ <span class="text-danger">*</span></label>
                <input
                  type="text"
                  class="form-control"
                  v-model="newItemDraft.item_name"
                  placeholder="ระบุชื่อพัสดุ"
                  autofocus
                />
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold mb-1">รหัสพัสดุ</label>
                <input
                  type="text"
                  class="form-control"
                  v-model="newItemDraft.item_code"
                  placeholder="เว้นว่าง=สร้างอัตโนมัติ"
                />
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold mb-1">หมวดหมู่</label>
                <select class="form-select" v-model="newItemDraft.category_id">
                  <option value="">-- เลือกหมวดหมู่ --</option>
                  <option v-for="c in categories" :key="'mcat-' + c.id" :value="c.id">{{ c.name }}</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold mb-1">ประเภทพัสดุ</label>
                <select class="form-select" v-model="newItemDraft.item_type_id">
                  <option value="">-- เลือกประเภท --</option>
                  <option v-for="t in itemTypes" :key="'mtp-' + t.id" :value="t.id">{{ t.name }}</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold mb-1">หน่วยนับ <span class="text-danger">*</span></label>
                <input
                  type="text"
                  class="form-control"
                  v-model="newItemDraft.unit_name"
                  list="receiveUnitOptions"
                  placeholder="เช่น ชิ้น, กล่อง"
                />
                <datalist id="receiveUnitOptions">
                  <option v-for="u in units" :key="'un-' + u.id" :value="u.name"></option>
                </datalist>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-bold mb-1">เลข Lot</label>
                <input type="text" class="form-control" v-model="newItemDraft.lot_number" placeholder="Lot Number" />
              </div>
              <div class="col-md-3">
                <label class="form-label fw-bold mb-1">วันหมดอายุ (Expiry)</label>
                <input type="date" class="form-control" v-model="newItemDraft.expiry_date" />
              </div>
              <div class="col-md-3">
                <label class="form-label fw-bold mb-1">ราคา/หน่วย (บ.)</label>
                <input type="number" step="any" min="0" class="form-control" v-model.number="newItemDraft.unit_cost" placeholder="0.00" />
              </div>
              <div class="col-md-3">
                <label class="form-label fw-bold mb-1">จำนวนที่รับเข้า <span class="text-danger">*</span></label>
                <div class="input-group">
                  <input
                    type="number"
                    step="1"
                    min="1"
                    class="form-control"
                    v-model.number="newItemDraft.qty"
                    @change="newItemDraft.qty = Math.max(1, Math.round(Number(newItemDraft.qty) || 1))"
                  />
                  <span class="input-group-text">{{ newItemDraft.unit_name || 'หน่วย' }}</span>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer border-top px-4 py-3">
            <button type="button" class="btn btn-light border rounded-pill px-4" @click="closeNewItemModal">
              ยกเลิก
            </button>
            <button type="button" class="btn btn-success rounded-pill px-4 fw-bold" @click="confirmNewItemModal">
              <i class="bi bi-plus-circle me-1"></i> เพิ่มรายการเข้าตาราง
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- ========================================== -->
    <!-- AI Delivery Note Upload & Scan Modal -->
    <!-- ========================================== -->
    <div v-if="showAIModal" class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.65); z-index: 1060;" @paste="handlePaste">
      <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
          <!-- Header -->
          <div class="modal-header bg-gradient-ai text-white py-3 px-4 border-0 d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
              <div class="p-2 bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                <i class="bi bi-stars fs-4 text-warning"></i>
              </div>
              <div>
                <h5 class="modal-title fw-bold mb-0">AI สแกนอ่านใบส่งของ & เพิ่มรายการรับเข้า</h5>
                <small class="opacity-75">อัปโหลดรูปถ่ายใบส่งของ / ใบกำกับภาษี หรือ PDF แล้วให้ AI ตรวจสอบและดึงรายการลงตารางรับเข้าอัตโนมัติ</small>
              </div>
            </div>
            <button type="button" class="btn-close btn-close-white" @click="closeAIModal"></button>
          </div>

          <!-- Body -->
          <div class="modal-body p-4 bg-light">
            <!-- Warning if warehouse not picked -->
            <div v-if="!form.warehouse_id" class="alert alert-warning border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 mb-3">
              <i class="bi bi-exclamation-triangle-fill fs-5"></i>
              <div>กรุณาเลือกคลังวัสดุที่ต้องการรับเข้าก่อน เพื่อให้ AI จับคู่รหัสพัสดุในคลังได้อย่างแม่นยำ</div>
            </div>

            <!-- Upload Area & File Preview -->
            <div class="row g-4 mb-3">
              <div :class="parsedData ? 'col-lg-4' : 'col-12'">
                <div 
                  class="upload-dropzone p-4 text-center rounded-4 border-2 border-dashed bg-white shadow-sm cursor-pointer position-relative h-100 d-flex flex-column justify-content-center align-items-center"
                  :class="{ 'border-primary bg-primary-subtle': isDragging }"
                  @dragover.prevent="isDragging = true"
                  @dragleave.prevent="isDragging = false"
                  @drop.prevent="onFileDrop"
                  @click="triggerFileInput"
                >
                  <input 
                    type="file" 
                    ref="fileInputRef" 
                    class="d-none" 
                    accept="image/*,application/pdf"
                    @change="onFileChange"
                  />

                  <!-- Image Preview -->
                  <div v-if="previewUrl" class="mb-2 w-100 text-center position-relative">
                    <img :src="previewUrl" alt="ใบส่งของ" class="img-fluid rounded-3 shadow-sm border" style="max-height: 220px; object-fit: contain;" />
                    <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1 rounded-circle" @click.stop="clearFile" title="ลบรูป">
                      <i class="bi bi-x"></i>
                    </button>
                  </div>

                  <!-- PDF Preview Icon -->
                  <div v-else-if="deliveryFile && deliveryFile.type === 'application/pdf'" class="mb-2 text-center position-relative w-100">
                    <i class="bi bi-file-earmark-pdf-fill text-danger display-4"></i>
                    <div class="fw-bold mt-2 text-dark text-truncate px-2">{{ deliveryFile.name }}</div>
                    <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1 rounded-circle" @click.stop="clearFile" title="ลบไฟล์">
                      <i class="bi bi-x"></i>
                    </button>
                  </div>

                  <!-- Empty upload state -->
                  <div v-else class="py-4">
                    <div class="icon-circle bg-primary-subtle text-primary mx-auto mb-3" style="width: 64px; height: 64px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                      <i class="bi bi-cloud-arrow-up-fill fs-2"></i>
                    </div>
                    <h6 class="fw-bold text-dark mb-1">ลากไฟล์ใบส่งของมาวางที่นี่ หรือคลิกเพื่อเลือกไฟล์</h6>
                    <small class="text-muted d-block mb-2">รองรับรูปถ่าย JPG, PNG, WEBP หรือไฟล์ PDF</small>
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1">
                      <i class="bi bi-clipboard-check me-1"></i> สามารถกด Ctrl + V เพื่อวางรูปภาพที่คัดลอกมาได้เลย
                    </span>
                  </div>

                  <!-- File name badge if selected -->
                  <div v-if="deliveryFile" class="small text-muted text-truncate w-100 mt-2">
                    <i class="bi bi-file-earmark-check text-success me-1"></i>{{ deliveryFile.name }} ({{ formatFileSize(deliveryFile.size) }})
                  </div>
                </div>
              </div>

              <!-- Action button when file selected but not yet scanned -->
              <div v-if="deliveryFile && !parsedData" class="col-12 text-center mt-3">
                <button 
                  type="button" 
                  class="btn btn-primary btn-lg rounded-pill px-5 fw-bold shadow"
                  :disabled="isScanning"
                  @click="scanDeliveryNote"
                >
                  <span v-if="isScanning" class="spinner-border spinner-border-sm me-2" role="status"></span>
                  <i v-else class="bi bi-stars text-warning me-2 fs-5"></i>
                  {{ isScanning ? 'AI กำลังอ่านและวิเคราะห์ใบส่งของ...' : 'เริ่มให้ AI อ่านรายการในเอกสาร' }}
                </button>
              </div>

              <!-- Header Summary extracted by AI -->
              <div v-if="parsedData" class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                  <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                      <i class="bi bi-receipt text-primary"></i> ข้อมูลหัวบิลที่ AI ตรวจพบ
                    </h6>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" @click="scanDeliveryNote" :disabled="isScanning">
                      <i class="bi bi-arrow-clockwise me-1"></i> สแกนใหม่
                    </button>
                  </div>
                  <div class="card-body p-4">
                    <div class="row g-3">
                      <div class="col-md-6">
                        <label class="form-label small text-muted mb-1">ผู้จำหน่าย / ร้านค้า</label>
                        <div class="d-flex align-items-center gap-2">
                          <input type="text" class="form-control form-control-sm fw-bold" v-model="parsedData.vendor_name" />
                          <span v-if="parsedData.matched_vendor" class="badge bg-success-subtle text-success border border-success-subtle text-nowrap">
                            <i class="bi bi-check-circle me-1"></i>จับคู่ร้านค้าสำเร็จ
                          </span>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label small text-muted mb-1">เลขที่ใบส่งของ / Invoice</label>
                        <input type="text" class="form-control form-control-sm fw-bold text-primary" v-model="parsedData.invoice_no" placeholder="เช่น IV-69001" />
                      </div>
                      <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">วันที่ในใบส่งของ</label>
                        <input type="date" class="form-control form-control-sm" v-model="parsedData.delivery_date" />
                      </div>
                      <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">อ้างอิงใบสั่งซื้อ (PO)</label>
                        <select class="form-select form-select-sm fw-semibold text-primary" v-model="parsedData.selected_po_id">
                          <option value="">-- ไม่ระบุ (รับอิสระ) --</option>
                          <option v-for="po in activePOs" :key="po.id" :value="po.id">
                            {{ po.po_number }} ({{ po.warehouse_name }})
                          </option>
                        </select>
                      </div>
                      <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">ยอดรวมทั้งสิ้น (บิล)</label>
                        <input type="text" class="form-control form-control-sm fw-bold text-danger text-end" :value="formatCurrency(parsedData.total_amount) + ' ฿'" readonly />
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Items Table extracted by AI -->
            <div v-if="parsedData && parsedData.items && parsedData.items.length > 0" class="card border-0 shadow-sm rounded-4 overflow-hidden mb-3">
              <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                  <h6 class="fw-bold text-dark mb-0">
                    <i class="bi bi-boxes text-success me-1"></i> รายการวัสดุที่ AI อ่านได้
                  </h6>
                  <span class="badge bg-primary-subtle text-primary rounded-pill">
                    {{ parsedData.items.length }} รายการ (เลือกนำเข้า {{ selectedParsedCount }} รายการ)
                  </span>
                  <span v-if="isParsedExclVat7" class="badge bg-warning-subtle text-dark border border-warning-subtle rounded-pill">
                    <i class="bi bi-percent me-1"></i>ตรวจพบบิลแยก VAT 7% (ระบบจะตั้ง +VAT 7% ท้ายบิลให้อัตโนมัติ)
                  </span>
                </div>
                <div class="d-flex gap-2">
                  <button type="button" class="btn btn-sm btn-link text-decoration-none p-0 text-primary fw-bold" @click="toggleSelectAllItems(true)">เลือกทั้งหมด</button>
                  <span class="text-muted">|</span>
                  <button type="button" class="btn btn-sm btn-link text-decoration-none p-0 text-secondary" @click="toggleSelectAllItems(false)">ยกเลิกทั้งหมด</button>
                </div>
              </div>

              <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                  <thead class="table-light small text-secondary">
                    <tr>
                      <th class="text-center" style="width: 45px;">
                        <input type="checkbox" class="form-check-input" :checked="isAllParsedSelected" @change="toggleSelectAllItems($event.target.checked)" />
                      </th>
                      <th style="width: 50px;" class="text-center">ลำดับ</th>
                      <th style="min-width: 200px;">ชื่อรายการตามใบส่งของ</th>
                      <th style="min-width: 240px;">จับคู่กับพัสดุในคลัง</th>
                      <th style="width: 130px;">Lot No.</th>
                      <th style="width: 140px;">วันหมดอายุ</th>
                      <th style="width: 110px;" class="text-end">จำนวน</th>
                      <th style="width: 100px;">หน่วยนับ</th>
                      <th style="width: 120px;" class="text-end">ราคา/หน่วย</th>
                      <th style="width: 120px;" class="text-end pe-4">รวม (บาท)</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(it, idx) in parsedData.items" :key="idx" :class="{ 'table-light text-muted': !it.selected }">
                      <td class="text-center">
                        <input type="checkbox" class="form-check-input" v-model="it.selected" />
                      </td>
                      <td class="text-center small">{{ idx + 1 }}</td>
                      <td>
                        <div class="fw-bold text-dark">{{ it.item_name }}</div>
                        <small class="text-muted" v-if="it.item_code">รหัส/รุ่น: {{ it.item_code }}</small>
                      </td>
                      <td>
                        <!-- Matching Dropdown -->
                        <select class="form-select form-select-sm" v-model="it.matched_item_id" @change="onItemMatchChange(it)">
                          <option :value="0">✨ [สร้างเป็นพัสดุใหม่ตามบิลนี้]</option>
                          <option v-for="m in items" :key="m.id" :value="m.id">
                            [{{ m.item_code }}] {{ m.item_name }}
                          </option>
                        </select>
                        <small v-if="it.matched_item_id > 0" class="text-success d-block mt-1">
                          <i class="bi bi-check-circle-fill me-1"></i>ตรงกับพัสดุเดิมในคลัง
                        </small>
                        <small v-else class="text-primary d-block mt-1">
                          <i class="bi bi-plus-circle-fill me-1"></i>ระบบจะสร้างรหัสวัสดุใหม่อัตโนมัติ
                        </small>
                      </td>
                      <td>
                        <input type="text" class="form-control form-control-sm" v-model="it.lot_number" placeholder="Lot No." />
                      </td>
                      <td>
                        <input type="date" class="form-control form-control-sm" v-model="it.expiry_date" />
                      </td>
                      <td>
                        <input type="number" step="1" min="1" class="form-control form-control-sm text-end fw-bold text-success" v-model.number="it.qty" @change="it.qty = Math.max(1, Math.round(Number(it.qty) || 1))" />
                      </td>
                      <td>
                        <input type="text" class="form-control form-control-sm" v-model="it.unit_name" placeholder="หน่วย" />
                      </td>
                      <td>
                        <input type="number" step="any" min="0" class="form-control form-control-sm text-end text-primary" v-model.number="it.unit_price" />
                      </td>
                      <td class="text-end fw-bold pe-4">
                        {{ formatCurrency(it.qty * it.unit_price) }}
                      </td>
                    </tr>
                  </tbody>
                  <tfoot class="table-light">
                    <tr>
                      <td colspan="9" class="text-end fw-bold">ยอดรวมรายการที่เลือกนำเข้า:</td>
                      <td class="text-end fw-bold text-danger pe-4 fs-6">{{ formatCurrency(selectedParsedTotal) }} ฿</td>
                    </tr>
                  </tfoot>
                </table>
              </div>
            </div>

            <!-- Error message if scan failed -->
            <div v-if="scanError" class="alert alert-danger border-0 shadow-sm rounded-3 mt-3 d-flex align-items-center gap-2">
              <i class="bi bi-exclamation-octagon-fill fs-5"></i>
              <div>{{ scanError }}</div>
            </div>

          </div>

          <!-- Footer -->
          <div class="modal-footer bg-white px-4 py-3 border-top d-flex justify-content-between align-items-center">
            <button type="button" class="btn btn-outline-secondary rounded-pill px-4" @click="closeAIModal">
              ยกเลิก
            </button>
            <button 
              type="button" 
              class="btn btn-success rounded-pill px-4 fw-bold shadow-sm d-flex align-items-center gap-2"
              :disabled="!parsedData || selectedParsedCount === 0"
              @click="applyAIDataToReceiveForm"
            >
              <i class="bi bi-box-arrow-in-down-right fs-5"></i>
              <span>นำเข้ารายการวัสดุสู่แบบฟอร์มรับเข้า ({{ selectedParsedCount }} รายการ)</span>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- ========================================== -->
    <!-- Excel / CSV Bulk Receive & Opening Stock Modal -->
    <!-- ========================================== -->
    <div v-if="showImportModal && isAdmin" class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.65); z-index: 1060;">
      <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
          <div class="modal-header bg-success text-white py-3 px-4 border-0 d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
              <div class="p-2 bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                <i class="bi bi-file-earmark-spreadsheet-fill fs-4"></i>
              </div>
              <div>
                <h5 class="modal-title fw-bold mb-0">นำเข้า Excel / CSV รับเข้าคลัง &amp; ยกยอดสต๊อก</h5>
                <small class="opacity-75">รองรับทั้งไฟล์ Excel ที่มีหัวตาราง และไฟล์/ข้อความ CSV 7 คอลัมน์ (รหัส, ชื่อ, Lot, Exp/ว่าง, ราคา, จำนวน, หน่วย)</small>
              </div>
            </div>
            <button type="button" class="btn-close btn-close-white" @click="closeImportModal"></button>
          </div>

          <div class="modal-body p-4 bg-light">
            <div v-if="!form.warehouse_id" class="alert alert-warning border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 mb-3">
              <i class="bi bi-exclamation-triangle-fill fs-5"></i>
              <div>กรุณาเลือกคลังวัสดุในแบบฟอร์มหลักก่อนนำเข้า</div>
            </div>

            <!-- Template Banner -->
            <div class="card border-0 bg-white shadow-xs rounded-4 mb-3">
              <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small">
                  <div class="fw-bold text-dark">
                    <i class="bi bi-info-circle-fill text-success me-1"></i>
                    คลังปลายทาง: <span class="text-success">{{ activeReceiveWarehouseLabel }}</span>
                  </div>
                  <div class="text-muted">
                    หากรหัส/ชื่อวัสดุยังไม่มีในคลัง ระบบจะสร้างทะเบียนวัสดุ (`inv_items`) และหน่วยนับ (`inv_units`) ให้อัตโนมัติเมื่อกดบันทึกรับเข้า
                  </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-bold" @click="downloadReceiveTemplate">
                  <i class="bi bi-download me-1"></i> ดาวน์โหลดแม่แบบ Excel (.xlsx)
                </button>
              </div>
            </div>

            <!-- Mode Tabs: File Upload or Copy-Paste CSV -->
            <div class="card border-0 shadow-sm rounded-4 mb-3">
              <div class="card-header bg-white border-bottom pt-3 px-3 pb-0">
                <ul class="nav nav-tabs border-bottom-0">
                  <li class="nav-item">
                    <button type="button" class="nav-link fw-bold" :class="{ active: importMode === 'file' }" @click="importMode = 'file'">
                      <i class="bi bi-upload me-1"></i> เลือกไฟล์ Excel / CSV
                    </button>
                  </li>
                  <li class="nav-item">
                    <button type="button" class="nav-link fw-bold" :class="{ active: importMode === 'paste' }" @click="importMode = 'paste'">
                      <i class="bi bi-clipboard-plus me-1"></i> วางข้อความ CSV โดยตรง
                    </button>
                  </li>
                </ul>
              </div>

              <div class="card-body p-3">
                <div v-if="importMode === 'file'" class="text-center py-3 border-2 border-dashed rounded-3 bg-light-subtle">
                  <input
                    type="file"
                    ref="excelFileInputRef"
                    class="d-none"
                    accept=".xlsx,.xls,.csv"
                    @change="onImportFileChange"
                  />
                  <div v-if="!importFileName">
                    <i class="bi bi-cloud-arrow-up text-success fs-1 d-block mb-2"></i>
                    <div class="fw-bold text-dark mb-1">เลือกไฟล์ .xlsx, .xls หรือ .csv จากเครื่อง</div>
                    <div class="small text-muted mb-3">รองรับทั้งแบบมีหัวตารางและแบบไม่มีหัวตาราง (รหัส, ชื่อ, Lot, วันหมดอายุ, ราคา, จำนวน, หน่วย)</div>
                    <button type="button" class="btn btn-success rounded-pill px-4 fw-bold" @click="triggerExcelFileInput">
                      <i class="bi bi-folder2-open me-1"></i> เลือกไฟล์จากเครื่อง
                    </button>
                  </div>
                  <div v-else class="d-flex flex-wrap align-items-center justify-content-center gap-3">
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fs-6">
                      <i class="bi bi-file-earmark-check me-1"></i> {{ importFileName }}
                    </span>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" @click="triggerExcelFileInput">เปลี่ยนไฟล์</button>
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" @click="clearImportData">ล้างรายการ</button>
                  </div>
                </div>

                <div v-else>
                  <label class="form-label small fw-bold mb-1">วางข้อมูล CSV ที่นี่ (1 บรรทัดต่อ 1 รายการ):</label>
                  <textarea
                    class="form-control font-monospace small mb-2"
                    rows="6"
                    v-model="importCsvText"
                    placeholder="ตัวอย่าง:&#10;HK0001,กระดาษทิชชู่ม้วน,6810,,115,98,ม้วน&#10;OS0001,กระดาษทำปกสี เอ4,6810,,100,15,รีม"
                  ></textarea>
                  <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" @click="clearImportData">ล้างข้อความ</button>
                    <button type="button" class="btn btn-sm btn-success rounded-pill px-4 fw-bold" @click="parsePastedCsv" :disabled="!importCsvText.trim()">
                      <i class="bi bi-table me-1"></i> อ่านข้อมูลและตรวจสอบ (Preview)
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Preview Table -->
            <div v-if="importPreviewRows.length > 0" class="card border-0 shadow-sm rounded-4 overflow-hidden">
              <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                  <h6 class="fw-bold text-dark mb-0">
                    <i class="bi bi-list-check text-success me-1"></i> ตรวจสอบรายการก่อนนำเข้า
                  </h6>
                  <span class="badge bg-primary-subtle text-primary rounded-pill">
                    ทั้งหมด {{ importPreviewRows.length }} รายการ
                  </span>
                  <span class="badge bg-success-subtle text-success rounded-pill">
                    เลือกนำเข้า {{ importSelectedCount }} รายการ (ยอดรับ > 0: {{ importPositiveSelectedCount }})
                  </span>
                  <span v-if="importZeroQtyCount > 0" class="badge bg-warning-subtle text-warning-emphasis rounded-pill">
                    ยอด 0 จำนวน {{ importZeroQtyCount }} รายการ
                  </span>
                </div>
                <div class="d-flex align-items-center gap-3 small">
                  <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" id="markOpeningCheck" v-model="importMarkAsOpening" />
                    <label class="form-check-label fw-semibold" for="markOpeningCheck">ตั้งหัวบิลเป็นยอดยกมา (OPEN)</label>
                  </div>
                  <div v-if="importZeroQtyCount > 0" class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" id="includeZeroQtyCheck" v-model="importIncludeZeroQty" @change="onToggleIncludeZeroQty" />
                    <label class="form-check-label fw-semibold" for="includeZeroQtyCheck">สร้างทะเบียนให้รายการยอด 0 ด้วย</label>
                  </div>
                </div>
              </div>

              <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                <table class="table table-sm table-hover align-middle mb-0 small">
                  <thead class="table-light sticky-top">
                    <tr>
                      <th class="text-center" style="width: 40px;">
                        <input type="checkbox" class="form-check-input" :checked="isAllImportSelected" @change="toggleSelectAllImport($event.target.checked)" />
                      </th>
                      <th>รหัสวัสดุ</th>
                      <th>ชื่อวัสดุ</th>
                      <th>สถานะการจับคู่</th>
                      <th>Lot</th>
                      <th class="text-end">ราคา/หน่วย</th>
                      <th class="text-end">จำนวน</th>
                      <th>หน่วยนับ</th>
                      <th class="text-end pe-3">รวม (บาท)</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(row, idx) in importPreviewRows" :key="idx" :class="{ 'table-light text-muted': !row.selected }">
                      <td class="text-center">
                        <input type="checkbox" class="form-check-input" v-model="row.selected" />
                      </td>
                      <td class="font-monospace fw-bold">{{ row.item_code || '(สร้างอัตโนมัติ)' }}</td>
                      <td class="fw-bold text-dark">{{ row.item_name }}</td>
                      <td>
                        <span v-if="row.matched_item_id > 0" class="badge bg-success-subtle text-success border border-success-subtle">
                          ตรงกับพัสดุเดิม
                        </span>
                        <span v-else class="badge bg-primary-subtle text-primary border border-primary-subtle">
                          สร้างพัสดุใหม่ในคลัง
                        </span>
                        <span v-if="row.qty <= 0" class="badge bg-warning-subtle text-warning-emphasis ms-1">ยอด 0</span>
                      </td>
                      <td>{{ row.lot_number || '-' }}</td>
                      <td class="text-end">{{ formatCurrency(row.unit_cost) }}</td>
                      <td class="text-end fw-bold" :class="row.qty > 0 ? 'text-success' : 'text-secondary'">{{ row.qty }}</td>
                      <td>{{ row.unit_name || '-' }}</td>
                      <td class="text-end fw-bold pe-3">{{ formatCurrency(row.qty * row.unit_cost) }}</td>
                    </tr>
                  </tbody>
                  <tfoot class="table-light">
                    <tr class="fw-bold">
                      <td colspan="6" class="text-end">รวมรายการที่เลือก:</td>
                      <td class="text-end text-success">{{ importTotalQty }}</td>
                      <td></td>
                      <td class="text-end text-danger pe-3">{{ formatCurrency(importTotalAmount) }} ฿</td>
                    </tr>
                  </tfoot>
                </table>
              </div>
            </div>
          </div>

          <div class="modal-footer bg-white px-4 py-3 border-top d-flex justify-content-between align-items-center">
            <button type="button" class="btn btn-outline-secondary rounded-pill px-4" @click="closeImportModal">ปิด</button>
            <button
              type="button"
              class="btn btn-success rounded-pill px-4 fw-bold shadow-sm"
              :disabled="importSelectedCount === 0 || !form.warehouse_id"
              @click="applyImportRowsToReceiveForm"
            >
              <i class="bi bi-box-arrow-in-down-right me-1"></i>
              นำเข้ารายการสู่แบบฟอร์มรับเข้า ({{ importSelectedCount }} รายการ)
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import moment from 'moment';
import Swal from 'sweetalert2';
import * as XLSX from 'xlsx';

export default {
  name: 'InventoryReceive',
  props: {
    warehouseId: {
      type: [String, Number],
      default: ''
    }
  },
  data() {
    return {
      warehouses: [],
      vendors: [],
      categories: [],
      itemTypes: [],
      units: [],
      items: [],
      activePOs: [],
      selectedItems: [],
      searchQuery: '',
      isDropdownOpen: false,
      isSubmitting: false,
      receiptHistory: [],
      receiptTypeSummary: [],
      loadingReceipts: false,
      receiptHistorySearch: '',
      receiptHistoryItemTypeId: '',
      receiptHistoryMonth: '',
      receiptHistoryYear: '',
      receiptHistoryPage: 1,
      receiptHistoryPageSize: 10,
      showReceiptDetailModal: false,
      loadingReceiptDetail: false,
      activeReceiptDetail: null,
      
      form: {
        warehouse_id: '',
        receipt_date: moment().format('YYYY-MM-DDTHH:mm'),
        receipt_no: `RC-${moment().format('YYMMDDHHmmss')}`,
        invoice_no: '',
        vat_mode: 'none',
        vendor_id: '',
        remark: '',
        po_id: '',
        attachment_url: '',
        attachment_name: '',
        user_name: localStorage.getItem('user_name') || 'Admin'
      },
      
      currentItem: {
        item_id: '',
        isNewItem: false,
        item_code: '',
        item_name: '',
        category_id: '',
        item_type_id: '',
        lot_number: '',
        expiry_date: '',
        qty: 1,
        unit_id: '',
        unit_name: '',
        unit_cost: 0,
        lot_control: 0,
        expiry_control: 0
      },

      // New Item Modal
      showNewItemModal: false,
      newItemDraft: {
        item_code: '',
        item_name: '',
        category_id: '',
        item_type_id: '',
        lot_number: '',
        expiry_date: '',
        qty: 1,
        unit_name: 'ชิ้น',
        unit_cost: 0
      },

      // AI Delivery Note Scanning
      showAIModal: false,
      isDragging: false,
      isScanning: false,
      scanError: '',
      deliveryFile: null,
      previewUrl: null,
      parsedData: null,

      // Excel / CSV Bulk Receive & Opening Stock (Admin Only)
      isAdmin: false,
      showImportModal: false,
      importMode: 'file',
      importFileName: '',
      importCsvText: '',
      importPreviewRows: [],
      importMarkAsOpening: true,
      importIncludeZeroQty: true,
      isEditingReceipt: false,
      savingReceiptEdit: false,
      editAddItemId: '',
      editReceiptForm: {
        id: null,
        receipt_date: '',
        invoice_no: '',
        vendor_id: '',
        remark: '',
        items: []
      }
    };
  },
  computed: {
    filteredItems() {
      if (!this.searchQuery) return this.items;
      const q = this.searchQuery.toLowerCase();
      return this.items.filter(m => 
        m.item_name.toLowerCase().includes(q) || 
        m.item_code.toLowerCase().includes(q)
      );
    },
    subTotalAmount() {
      const raw = this.selectedItems.reduce(
        (sum, item) => sum + Math.round((Number(item.qty) || 0) * (Number(item.unit_cost) || 0) * 100) / 100,
        0
      );
      return Math.round(raw * 100) / 100;
    },
    vatAmount() {
      if (this.form.vat_mode !== 'excl7') return 0;
      return Math.round(this.subTotalAmount * 0.07 * 100) / 100;
    },
    totalAmount() {
      return Math.round((this.subTotalAmount + this.vatAmount) * 100) / 100;
    },
    isParsedExclVat7() {
      if (!this.parsedData) return false;
      if (this.parsedData.vat_mode === 'excl7') return true;
      const grand = Number(this.parsedData.total_amount) || 0;
      const sub = this.selectedParsedTotal;
      if (grand > 0 && sub > 0 && Math.abs(sub * 1.07 - grand) <= 2 && Math.abs(sub - grand) > 2) {
        return true;
      }
      return false;
    },
    paginatedReceipts() {
      const start = (this.receiptHistoryPage - 1) * this.receiptHistoryPageSize;
      return this.receiptHistory.slice(start, start + this.receiptHistoryPageSize);
    },
    receiptTypeSummaryTotal() {
      return this.receiptTypeSummary.reduce((sum, ts) => sum + (Number(ts.total_amount) || 0), 0);
    },
    thaiMonthNames() {
      return ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    },
    receiptHistoryYearOptions() {
      const y = new Date().getFullYear();
      return [y - 2, y - 1, y, y + 1];
    },
    editReceiptTotal() {
      return (this.editReceiptForm.items || []).reduce(
        (sum, it) => sum + ((Number(it.qty) || 0) * (Number(it.unit_cost) || 0)),
        0
      );
    },
    selectedParsedCount() {
      if (!this.parsedData || !this.parsedData.items) return 0;
      return this.parsedData.items.filter(it => it.selected).length;
    },
    selectedParsedTotal() {
      if (!this.parsedData || !this.parsedData.items) return 0;
      return this.parsedData.items
        .filter(it => it.selected)
        .reduce((sum, it) => sum + ((Number(it.qty) || 0) * (Number(it.unit_price) || 0)), 0);
    },
    isAllParsedSelected() {
      if (!this.parsedData || !this.parsedData.items || this.parsedData.items.length === 0) return false;
      return this.parsedData.items.every(it => it.selected);
    },
    activeReceiveWarehouseLabel() {
      const w = this.warehouses.find(x => String(x.id) === String(this.form.warehouse_id));
      return w ? `[${w.code}] ${w.name}` : 'ยังไม่ได้เลือกคลัง';
    },
    importZeroQtyCount() {
      return this.importPreviewRows.filter(r => Number(r.qty) <= 0).length;
    },
    importSelectedCount() {
      return this.importPreviewRows.filter(r => r.selected).length;
    },
    importPositiveSelectedCount() {
      return this.importPreviewRows.filter(r => r.selected && Number(r.qty) > 0).length;
    },
    importTotalQty() {
      return this.importPreviewRows
        .filter(r => r.selected)
        .reduce((sum, r) => sum + (Number(r.qty) || 0), 0);
    },
    importTotalAmount() {
      return this.importPreviewRows
        .filter(r => r.selected)
        .reduce((sum, r) => sum + ((Number(r.qty) || 0) * (Number(r.unit_cost) || 0)), 0);
    },
    isAllImportSelected() {
      if (this.importPreviewRows.length === 0) return false;
      return this.importPreviewRows.every(r => r.selected);
    }
  },
  watch: {
    '$route.query.po_id'(newPoId) {
      if (newPoId && String(newPoId) !== String(this.form.po_id)) {
        this.form.po_id = parseInt(newPoId);
        this.onPOSelect();
      }
    },
    'form.receipt_no'(newVal, oldVal) {
      const nextLot = String(newVal || '').trim();
      const prevLot = String(oldVal || '').trim();
      if ((this.currentItem.item_id || this.currentItem.isNewItem) && (!this.currentItem.lot_number || this.currentItem.lot_number === prevLot)) {
        this.currentItem.lot_number = nextLot;
      }
      if (this.showNewItemModal && (!this.newItemDraft.lot_number || this.newItemDraft.lot_number === prevLot)) {
        this.newItemDraft.lot_number = nextLot;
      }
      this.selectedItems.forEach((it) => {
        if (!it.lot_number || it.lot_number === prevLot) {
          it.lot_number = nextLot;
        }
      });
    },
    'parsedData.invoice_no'(newVal, oldVal) {
      if (!this.parsedData || !Array.isArray(this.parsedData.items)) return;
      const nextLot = String(newVal || '').trim();
      const prevLot = String(oldVal || '').trim();
      this.parsedData.items.forEach((it) => {
        if (!it.lot_number || it.lot_number === prevLot) {
          it.lot_number = nextLot;
        }
      });
    }
  },
  mounted() {
    this.checkAdminStatus();
    this.fetchMasters();
    document.addEventListener('click', this.handleOutsideClick);
  },
  beforeUnmount() {
    document.removeEventListener('click', this.handleOutsideClick);
    if (this.previewUrl) {
      URL.revokeObjectURL(this.previewUrl);
    }
  },
  methods: {
    formatFileUrl(url) {
      if (!url) return '';
      if (url.startsWith('/vue-app/vite-digital/uploads/')) {
        return url.replace('/vue-app/vite-digital/uploads/', '/backend/uploads/');
      }
      return url;
    },
    async checkAdminStatus() {
      try {
        const token = localStorage.getItem('user_token');
        const config = token ? { headers: { Authorization: `Bearer ${token}` } } : {};
        const response = await axios.get('/api-hosoffice/get_user_profile.php', config);
        if (response.data && response.data.status === 'success') {
          const accessUser = response.data.access_user ? String(response.data.access_user).split(':') : [];
          this.isAdmin = accessUser.includes('administrator');
        } else {
          this.isAdmin = false;
        }
      } catch (err) {
        console.error('Error checking admin status in Receive:', err);
        this.isAdmin = false;
      }
    },
    async deleteReceipt(rc) {
      const confirmRes = await Swal.fire({
        icon: 'warning',
        title: 'ยืนยันยกเลิกใบรับเข้า?',
        html: `ต้องการยกเลิกและลบใบรับเข้า <b>${rc.receipt_no || rc.invoice_no || rc.id}</b><br>จำนวน <b>${rc.item_count || '-'}</b> รายการ (ยอดรวม <b>${this.formatCurrency(rc.total_amount)}</b> บาท)<br><small class="text-danger">ระบบจะหักยอดสต๊อกคืนทั้งหมดของใบรับเข้านี้</small>`,
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'ยืนยันยกเลิกใบรับเข้า',
        cancelButtonText: 'ปิด'
      });
      if (!confirmRes.isConfirmed) return;
      try {
        const token = localStorage.getItem('user_token') || '';
        const config = token ? { headers: { Authorization: `Bearer ${token}` } } : {};
        const res = await axios.post('/api-digital/inventory/receipt_delete.php', { id: rc.id }, config);
        if (res.data?.status === 'success') {
          await Swal.fire({ icon: 'success', title: 'ยกเลิกเรียบร้อย', text: res.data.message, timer: 1800, showConfirmButton: false });
          await this.fetchReceiptsHistory();
          if (typeof this.onWarehouseChange === 'function') {
            this.onWarehouseChange();
          }
        } else {
          Swal.fire('ไม่สามารถยกเลิกได้', res.data?.message || 'เกิดข้อผิดพลาด', 'error');
        }
      } catch (err) {
        Swal.fire('ไม่สามารถยกเลิกได้', err.response?.data?.message || err.message, 'error');
      }
    },
    formatCurrency(val) {
      return parseFloat(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    },
    async fetchMasters() {
      try {
        const userId = localStorage.getItem('user_id') || '';
        const token = localStorage.getItem('user_token') || '';
        const config = token ? { headers: { Authorization: `Bearer ${token}` } } : {};
        const wh = this.warehouseId || localStorage.getItem('selected_warehouse_id');
        const poUrl = wh ? `/api-digital/inventory/po_active_list.php?warehouse_id=${wh}` : '/api-digital/inventory/po_active_list.php';
        const [whRes, poRes] = await Promise.all([
          axios.get(`/api-digital/inventory/warehouses.php?user_id=${userId}&is_admin=1`, config),
          axios.get(poUrl)
        ]);
        if (whRes.data.status === 'success') {
          // Filter only active warehouses
          this.warehouses = whRes.data.data.filter(w => Number(w.active) === 1);
          if (wh) {
            this.form.warehouse_id = parseInt(wh);
            this.onWarehouseChange();
          }
        }
        if (poRes.data.status === 'success') {
          this.activePOs = poRes.data.data;
        }

        const queryPoId = this.$route?.query?.po_id;
        if (queryPoId) {
          this.form.po_id = parseInt(queryPoId);
          await this.onPOSelect();
        }
      } catch (err) {
        console.error(err);
      }
    },
    async onPOSelect() {
      if (!this.form.po_id) {
        this.selectedItems = [];
        return;
      }
      try {
        const res = await axios.get(`/api-digital/inventory/po_get.php?id=${this.form.po_id}`);
        if (res.data.status === 'success') {
          const poData = res.data.data;
          if (poData.warehouse_id) {
            this.form.warehouse_id = parseInt(poData.warehouse_id);
          }

          await Promise.all([
            this.fetchItems(),
            this.fetchVendors()
          ]);

          if (poData.vendor_id && !this.form.vendor_id) {
            this.form.vendor_id = parseInt(poData.vendor_id);
          }
          if (!this.form.remark && poData.po_number) {
            this.form.remark = `รับเข้าจากใบสั่งซื้อ ${poData.po_number}`;
          }

          // If there are already items (e.g., from AI Delivery Note), ask whether to keep them or replace with PO items
          if (this.selectedItems.length > 0) {
            const choice = await Swal.fire({
              title: 'มีรายการวัสดุในตารางแล้ว',
              text: `ต้องการคงรายการจากใบส่งของเดิมไว้ (ผูกเฉพาะเลขที่ ${poData.po_number}) หรือดึงรายการจากใบ PO มาแทนที่?`,
              icon: 'question',
              showDenyButton: true,
              confirmButtonText: 'คงรายการตามใบส่งของ',
              denyButtonText: 'ดึงรายการจากใบ PO แทน',
              confirmButtonColor: '#198754',
              denyButtonColor: '#0d6efd'
            });

            if (choice.isConfirmed) {
              this.linkSelectedItemsWithPOItems(poData.items || []);
              Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: `ผูกใบสั่งซื้อ ${poData.po_number} กับรายการตามใบส่งของเรียบร้อยแล้ว`,
                showConfirmButton: false,
                timer: 3000
              });
              return;
            } else if (!choice.isDenied) {
              return;
            }
          } else if (poData.vendor_id) {
            this.form.vendor_id = parseInt(poData.vendor_id);
          }

          // Clear current selected and populate from PO
          this.selectedItems = [];

          (poData.items || []).forEach(i => {
            const qtyOrdered = Number(i.qty_ordered);
            const qtyReceived = Number(i.qty_received || 0);
            const qtyRemaining = qtyOrdered - qtyReceived;

            if (qtyRemaining > 0) {
              this.selectedItems.push({
                po_item_id: i.id,
                item_id: Number(i.item_id || 0),
                item_code: i.item_code || '',
                item_name: i.item_name_en && i.item_name && i.item_name !== i.item_name_en
                  ? `${i.item_name} (${i.item_name_en})`
                  : (i.item_name || i.item_name_en || 'ไม่ระบุชื่อ'),
                item_name_en: i.item_name_en || '',
                unit_id: Number(i.unit_id || i.item_unit_id || 0),
                unit_name: i.unit_name || 'หน่วย',
                qty: qtyRemaining,
                qty_remaining: qtyRemaining,
                unit_cost: Number(i.unit_price || 0),
                lot_number: (this.form.receipt_no || '').trim(),
                expiry_date: '',
                lot_control: 0,
                expiry_control: 0
              });
            }
          });

          if (this.selectedItems.length === 0) {
            Swal.fire('แจ้งเตือน', 'PO นี้รับวัสดุครบหมดแล้ว', 'info');
          } else {
            Swal.fire({
              toast: true,
              position: 'top-end',
              icon: 'success',
              title: `ดึงรายการจาก ${poData.po_number} (${this.selectedItems.length} รายการ) สำเร็จ`,
              showConfirmButton: false,
              timer: 3000
            });
          }
        }
      } catch (err) {
        console.error(err);
        Swal.fire('Error', 'ไม่สามารถดึงข้อมูล PO ได้', 'error');
      }
    },
    linkSelectedItemsWithPOItems(poItems) {
      if (!Array.isArray(poItems) || poItems.length === 0) return;
      this.selectedItems.forEach((row) => {
        if (row.po_item_id) return;
        const rName = (row.item_name || '').toLowerCase();
        const rCode = (row.item_code || '').toLowerCase();
        const match = poItems.find((pi) => {
          if (row.item_id && Number(pi.item_id) === Number(row.item_id)) return true;
          const pName = (pi.item_name || '').toLowerCase();
          const pNameEn = (pi.item_name_en || '').toLowerCase();
          const pCode = (pi.item_code || '').toLowerCase();
          if (rCode && pCode && rCode === pCode) return true;
          if (rName && pName && (rName.includes(pName) || pName.includes(rName))) return true;
          if (rName && pNameEn && (rName.includes(pNameEn) || pNameEn.includes(rName))) return true;
          return false;
        });
        if (match) {
          row.po_item_id = match.id;
        }
      });
    },
    async onWarehouseChange() {
      await Promise.all([
        this.fetchItems(),
        this.fetchVendors(),
        this.fetchMasterOptions(),
        this.fetchReceiptsHistory()
      ]);
    },
    async fetchMasterOptions() {
      if (!this.form.warehouse_id) {
        this.categories = [];
        this.itemTypes = [];
        this.units = [];
        return;
      }
      try {
        const [catRes, typeRes, unitRes] = await Promise.all([
          axios.get(`/api-digital/inventory/categories.php?warehouse_id=${this.form.warehouse_id}`).catch(() => null),
          axios.get(`/api-digital/inventory/item_types.php?warehouse_id=${this.form.warehouse_id}`).catch(() => null),
          axios.get(`/api-digital/inventory/units.php?warehouse_id=${this.form.warehouse_id}`).catch(() => null)
        ]);
        this.categories = catRes?.data?.status === 'success' ? (catRes.data.data || []) : [];
        this.itemTypes = typeRes?.data?.status === 'success' ? (typeRes.data.data || []) : [];
        this.units = unitRes?.data?.status === 'success' ? (unitRes.data.data || []) : [];
      } catch (err) {
        console.error('Error fetching master options in Receive:', err);
      }
    },
    formatReceiptDate(dt) {
      if (!dt) return '-';
      return moment(dt).format('DD/MM/YYYY HH:mm');
    },
    toggleReceiptTypeFilter(typeId) {
      const target = String(typeId || '');
      if (!target || target === '0') return;
      this.receiptHistoryItemTypeId = String(this.receiptHistoryItemTypeId) === target ? '' : target;
      this.fetchReceiptsHistory();
    },
    async fetchReceiptsHistory() {
      if (!this.form.warehouse_id) {
        this.receiptHistory = [];
        this.receiptTypeSummary = [];
        return;
      }
      this.loadingReceipts = true;
      this.receiptHistoryPage = 1;
      try {
        const params = new URLSearchParams({
          warehouse_id: this.form.warehouse_id,
          limit: '100'
        });
        if (this.receiptHistorySearch.trim()) {
          params.set('search', this.receiptHistorySearch.trim());
        }
        if (this.receiptHistoryItemTypeId) {
          params.set('item_type_id', this.receiptHistoryItemTypeId);
        }
        if (this.receiptHistoryMonth) {
          params.set('month', this.receiptHistoryMonth);
        }
        if (this.receiptHistoryYear) {
          params.set('year', this.receiptHistoryYear);
        }
        const res = await axios.get(`/api-digital/inventory/receipts_list.php?${params.toString()}`);
        if (res.data?.status === 'success') {
          this.receiptHistory = res.data.data || [];
          this.receiptTypeSummary = res.data.type_summary || [];
        }
      } catch (err) {
        console.error('Error fetching receipts history:', err);
      } finally {
        this.loadingReceipts = false;
      }
    },
    async viewReceiptDetail(receiptId, startInEdit = false) {
      this.showReceiptDetailModal = true;
      this.loadingReceiptDetail = true;
      this.isEditingReceipt = false;
      this.activeReceiptDetail = null;
      try {
        const res = await axios.get(`/api-digital/inventory/receipts_list.php?id=${receiptId}`);
        if (res.data?.status === 'success') {
          this.activeReceiptDetail = res.data.data;
          if (startInEdit) {
            this.startEditReceipt();
          }
        }
      } catch (err) {
        console.error('Error fetching receipt detail:', err);
      } finally {
        this.loadingReceiptDetail = false;
      }
    },
    startEditReceipt() {
      if (!this.activeReceiptDetail) return;
      const rc = this.activeReceiptDetail;
      this.editAddItemId = '';
      this.editReceiptForm = {
        id: rc.id,
        receipt_date: rc.receipt_date
          ? moment(rc.receipt_date).format('YYYY-MM-DDTHH:mm')
          : moment().format('YYYY-MM-DDTHH:mm'),
        invoice_no: rc.invoice_no || '',
        vendor_id: rc.vendor_id ? String(rc.vendor_id) : '',
        remark: rc.remark || '',
        items: (rc.items || []).map(it => ({
          item_id: String(it.item_id || ''),
          item_code: it.item_code || '',
          item_name: it.item_name || '',
          unit_id: it.unit_id || '',
          unit_name: it.unit_name || 'หน่วย',
          lot_number: it.lot_number || '',
          expiry_date: it.expiry_date || '',
          unit_cost: Number(it.unit_cost) || 0,
          qty: Number(it.qty) || 1
        }))
      };
      this.isEditingReceipt = true;
    },
    onEditReceiptItemChange(it) {
      const m = this.items.find(x => String(x.id) === String(it.item_id));
      if (!m) return;
      it.item_code = m.item_code || '';
      it.item_name = m.item_name || '';
      it.unit_id = m.unit_id || '';
      it.unit_name = m.unit_name || 'หน่วย';
    },
    cancelEditReceipt() {
      this.isEditingReceipt = false;
    },
    addEditReceiptItem() {
      if (!this.editAddItemId) return;
      const m = this.items.find(x => String(x.id) === String(this.editAddItemId));
      if (!m) return;
      this.editReceiptForm.items.push({
        item_id: m.id,
        item_code: m.item_code || '',
        item_name: m.item_name || '',
        unit_id: m.unit_id || '',
        unit_name: m.unit_name || 'หน่วย',
        lot_number: '',
        expiry_date: '',
        unit_cost: Number(m.last_purchase_price || m.standard_price || 0),
        qty: 1
      });
      this.editAddItemId = '';
    },
    removeEditReceiptItem(idx) {
      if (this.editReceiptForm.items.length <= 1) {
        Swal.fire('แจ้งเตือน', 'ใบรับเข้าต้องมีอย่างน้อย 1 รายการ', 'warning');
        return;
      }
      this.editReceiptForm.items.splice(idx, 1);
    },
    async saveEditedReceipt() {
      if (!this.editReceiptForm.id || this.editReceiptForm.items.length === 0) return;
      for (const it of this.editReceiptForm.items) {
        if ((Number(it.qty) || 0) <= 0) {
          Swal.fire('ข้อมูลไม่ถูกต้อง', `จำนวนของ "${it.item_name}" ต้องมากกว่า 0`, 'warning');
          return;
        }
      }
      this.savingReceiptEdit = true;
      try {
        const res = await axios.post('/api-digital/inventory/receipt_update.php', this.editReceiptForm);
        if (res.data?.status === 'success') {
          Swal.fire({
            icon: 'success',
            title: 'บันทึกการแก้ไขเรียบร้อย',
            text: res.data.message,
            timer: 1500,
            showConfirmButton: false
          });
          this.isEditingReceipt = false;
          await this.fetchReceiptsHistory();
          await this.fetchItems();
          await this.viewReceiptDetail(this.editReceiptForm.id, false);
        } else {
          Swal.fire('ไม่สามารถแก้ไขได้', res.data?.message || 'เกิดข้อผิดพลาด', 'error');
        }
      } catch (err) {
        Swal.fire('ข้อผิดพลาด', err.response?.data?.message || 'ไม่สามารถบันทึกการแก้ไขได้', 'error');
      } finally {
        this.savingReceiptEdit = false;
      }
    },
    async editReceiptDate(rc) {
      if (!rc || !rc.id) return;
      const currentVal = rc.receipt_date
        ? moment(rc.receipt_date).format('YYYY-MM-DDTHH:mm')
        : moment().format('YYYY-MM-DDTHH:mm');

      const result = await Swal.fire({
        title: `แก้ไขวันที่รับเข้า (${rc.receipt_no})`,
        html: `
          <div class="text-start">
            <label class="form-label small fw-bold">วันที่และเวลารับเข้าใหม่</label>
            <input id="swal-receipt-date" type="datetime-local" class="form-control" value="${currentVal}" />
            <div class="form-text small text-muted mt-2">
              * ระบบจะอัปเดตวันที่ในใบรับเข้าและประวัติความเคลื่อนไหว (Stock Card / รายงาน) ให้ตรงกัน
            </div>
          </div>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'บันทึกวันที่ใหม่',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: '#198754',
        preConfirm: () => {
          const el = document.getElementById('swal-receipt-date');
          if (!el || !el.value) {
            Swal.showValidationMessage('กรุณาระบุวันที่และเวลา');
            return false;
          }
          return el.value;
        }
      });

      if (!result.isConfirmed || !result.value) return;

      try {
        const res = await axios.post('/api-digital/inventory/receipts_list.php', {
          id: rc.id,
          receipt_date: result.value
        });
        if (res.data?.status === 'success') {
          Swal.fire({
            icon: 'success',
            title: 'แก้ไขวันที่รับเข้าเรียบร้อย',
            timer: 1300,
            showConfirmButton: false
          });
          await this.fetchReceiptsHistory();
          if (this.activeReceiptDetail && Number(this.activeReceiptDetail.id) === Number(rc.id)) {
            this.activeReceiptDetail.receipt_date = res.data.receipt_date;
          }
        } else {
          Swal.fire('ข้อผิดพลาด', res.data?.message || 'ไม่สามารถแก้ไขวันที่ได้', 'error');
        }
      } catch (err) {
        Swal.fire('ข้อผิดพลาด', err.response?.data?.message || 'ไม่สามารถแก้ไขวันที่ได้', 'error');
      }
    },
    async fetchVendors() {
      this.vendors = [];
      if (!this.form.warehouse_id) return;
      try {
        const res = await axios.get(`/api-digital/inventory/vendors.php?warehouse_id=${this.form.warehouse_id}`);
        if (res.data?.status === 'success') {
          this.vendors = res.data.data || [];
        }
      } catch (err) {
        console.error('Error fetching vendors in Receive:', err);
      }
    },
    async fetchItems() {
      // Fetch items only for the selected warehouse
      this.items = [];
      this.searchQuery = '';
      this.selectedItems = [];
      this.resetCurrentItem();
      if (!this.form.warehouse_id) return;
      
      try {
        const res = await axios.get(`/api-digital/inventory/items.php?warehouse_id=${this.form.warehouse_id}`);
        if (res.data.status === 'success') {
          this.items = res.data.data.filter(i => parseInt(i.active) === 1);
        }
      } catch (err) {
        console.error(err);
      }
    },
    startNewItem() {
      const q = (this.searchQuery || '').trim();
      this.newItemDraft = {
        item_code: '',
        item_name: q,
        category_id: '',
        item_type_id: '',
        lot_number: (this.form.receipt_no || '').trim(),
        expiry_date: '',
        qty: 1,
        unit_name: 'ชิ้น',
        unit_cost: 0
      };
      this.isDropdownOpen = false;
      this.showNewItemModal = true;
    },
    closeNewItemModal() {
      this.showNewItemModal = false;
    },
    handleOutsideClick(e) {
      if (!this.isDropdownOpen) return;
      const container = this.$refs.searchDropdownContainer;
      if (container && !container.contains(e.target)) {
        this.isDropdownOpen = false;
      }
    },
    confirmNewItemModal() {
      const cleanName = String(this.newItemDraft.item_name || '').trim();
      const cleanCode = String(this.newItemDraft.item_code || '').trim();
      const cleanUnit = String(this.newItemDraft.unit_name || '').trim();
      if (!cleanName) {
        return Swal.fire('ข้อมูลไม่ครบ', 'กรุณาระบุชื่อพัสดุใหม่', 'warning');
      }
      if (!cleanUnit) {
        return Swal.fire('ข้อมูลไม่ครบ', 'กรุณาระบุหน่วยนับของพัสดุใหม่', 'warning');
      }
      if (cleanCode) {
        const dup = this.items.find((x) => String(x.item_code || '').trim().toLowerCase() === cleanCode.toLowerCase());
        if (dup) {
          return Swal.fire('รหัสพัสดุซ้ำ', `รหัส "${cleanCode}" มีอยู่ในคลังแล้ว (${dup.item_name}) กรุณาเลือกจากรายการเดิมหรือเปลี่ยนรหัสใหม่`, 'warning');
        }
      }
      const qty = Math.max(1, Math.round(Number(this.newItemDraft.qty) || 1));
      const catObj = this.categories.find(c => Number(c.id) === Number(this.newItemDraft.category_id));
      const typeObj = this.itemTypes.find(t => Number(t.id) === Number(this.newItemDraft.item_type_id));

      this.selectedItems.push({
        item_id: 0,
        isNewItem: true,
        item_code: cleanCode,
        item_name: cleanName,
        category_id: this.newItemDraft.category_id || '',
        category_name: catObj ? catObj.name : '',
        item_type_id: this.newItemDraft.item_type_id || '',
        item_type_name: typeObj ? typeObj.name : '',
        lot_number: String(this.newItemDraft.lot_number || this.form.receipt_no || '').trim(),
        expiry_date: this.newItemDraft.expiry_date || '',
        qty,
        unit_id: 0,
        unit_name: cleanUnit,
        unit_cost: Number(this.newItemDraft.unit_cost) || 0,
        lot_control: 0,
        expiry_control: 0
      });
      this.showNewItemModal = false;
      this.searchQuery = '';
      this.resetCurrentItem();
    },
    selectItem(m) {
      this.currentItem.isNewItem = false;
      this.currentItem.item_id = m.id;
      this.currentItem.item_code = m.item_code;
      this.currentItem.item_name = m.item_name;
      this.currentItem.category_id = m.category_id || '';
      this.currentItem.item_type_id = m.item_type_id || '';
      this.currentItem.unit_id = m.unit_id;
      this.currentItem.unit_name = m.unit_name;
      this.currentItem.unit_cost = parseFloat(m.standard_price) || 0;
      this.currentItem.lot_control = m.lot_control;
      this.currentItem.expiry_control = m.expiry_control;
      this.currentItem.lot_number = (this.form.receipt_no || '').trim();
      
      this.searchQuery = `[${m.item_code}] ${m.item_name}`;
      this.isDropdownOpen = false;
    },
    addItem() {
      if ((!this.currentItem.item_id && !this.currentItem.isNewItem) || this.currentItem.qty <= 0) return;

      if (this.currentItem.isNewItem) {
        if (!String(this.currentItem.item_name || '').trim()) {
          return Swal.fire('ข้อมูลไม่ครบ', 'กรุณาระบุชื่อพัสดุใหม่', 'warning');
        }
        if (!String(this.currentItem.unit_name || '').trim()) {
          return Swal.fire('ข้อมูลไม่ครบ', 'กรุณาระบุหน่วยนับของพัสดุใหม่', 'warning');
        }
      }
      
      // Control Checks
      if (this.currentItem.lot_control && !this.currentItem.lot_number) {
        return Swal.fire('ข้อมูลไม่ครบ', 'วัสดุนี้จำเป็นต้องระบุเลข Lot', 'warning');
      }
      if (this.currentItem.expiry_control && !this.currentItem.expiry_date) {
        return Swal.fire('ข้อมูลไม่ครบ', 'วัสดุนี้จำเป็นต้องระบุวันหมดอายุ', 'warning');
      }

      const catObj = this.categories.find(c => Number(c.id) === Number(this.currentItem.category_id));
      const typeObj = this.itemTypes.find(t => Number(t.id) === Number(this.currentItem.item_type_id));

      this.selectedItems.push({
        ...this.currentItem,
        lot_number: String(this.currentItem.lot_number || this.form.receipt_no || '').trim(),
        category_name: catObj ? catObj.name : '',
        item_type_name: typeObj ? typeObj.name : ''
      });
      this.resetCurrentItem();
      this.searchQuery = '';
    },
    removeItem(index) {
      this.selectedItems.splice(index, 1);
    },
    resetCurrentItem() {
      this.currentItem = {
        item_id: '', isNewItem: false, item_code: '', item_name: '', category_id: '', item_type_id: '',
        lot_number: '', expiry_date: '', qty: 1, unit_id: '', unit_name: '', unit_cost: 0, lot_control: 0, expiry_control: 0
      };
    },
    resetAll() {
      this.form.receipt_no = `RC-${moment().format('YYMMDDHHmmss')}`;
      this.form.invoice_no = '';
      this.form.vat_mode = 'none';
      this.form.vendor_id = '';
      this.form.po_id = '';
      this.form.remark = '';
      this.form.attachment_url = '';
      this.form.attachment_name = '';
      this.selectedItems = [];
      this.resetCurrentItem();
      this.searchQuery = '';
    },
    onRowCategoryChange(item) {
      const catObj = this.categories.find((c) => Number(c.id) === Number(item.category_id));
      item.category_name = catObj ? catObj.name : '';
    },
    onRowItemTypeChange(item) {
      const typeObj = this.itemTypes.find((t) => Number(t.id) === Number(item.item_type_id));
      item.item_type_name = typeObj ? typeObj.name : '';
    },
    applyBulkNewItemType(typeId) {
      if (!typeId) return;
      const typeObj = this.itemTypes.find((t) => Number(t.id) === Number(typeId));
      this.selectedItems.forEach((item) => {
        if (!item.item_id) {
          item.item_type_id = typeObj ? typeObj.id : typeId;
          item.item_type_name = typeObj ? typeObj.name : '';
        }
      });
    },
    applyVatToUnitCosts() {
      if (this.form.vat_mode !== 'excl7') return;
      this.selectedItems.forEach((it) => {
        const base = Number(it.unit_cost) || 0;
        it.unit_cost = Math.round(base * 1.07 * 10000) / 10000;
      });
      this.form.vat_mode = 'none';
    },
    async submitTx() {
      if (this.selectedItems.length === 0) return;

      for (const it of this.selectedItems) {
        if (!it.item_id && !it.item_type_id) {
          return Swal.fire('ข้อมูลไม่ครบ', `กรุณาเลือก "ประเภทพัสดุ" ให้กับรายการใหม่: ${it.item_name}`, 'warning');
        }
        if (it.lot_control && !String(it.lot_number || '').trim()) {
          return Swal.fire('ข้อมูลไม่ครบ', `วัสดุ "${it.item_name}" จำเป็นต้องระบุเลข Lot`, 'warning');
        }
        if (it.expiry_control && !String(it.expiry_date || '').trim()) {
          return Swal.fire('ข้อมูลไม่ครบ', `วัสดุ "${it.item_name}" จำเป็นต้องระบุวันหมดอายุ`, 'warning');
        }
      }

      const overPoItems = this.selectedItems.filter((it) => it.qty_remaining && Number(it.qty) > Number(it.qty_remaining));
      if (overPoItems.length > 0) {
        const confirmOver = await Swal.fire({
          icon: 'warning',
          title: 'จำนวนรับเกินยอดค้างรับตาม PO',
          text: `มี ${overPoItems.length} รายการที่ระบุจำนวนมากกว่ายอดค้างรับใน PO ต้องการบันทึกต่อหรือไม่?`,
          showCancelButton: true,
          confirmButtonText: 'ยืนยันบันทึกต่อ',
          cancelButtonText: 'กลับไปแก้ไข'
        });
        if (!confirmOver.isConfirmed) return;
      }

      this.isSubmitting = true;
      try {
        const payload = {
          warehouse_id: this.form.warehouse_id,
          receipt_date: this.form.receipt_date,
          receipt_no: this.form.receipt_no,
          invoice_no: this.form.invoice_no,
          vat_mode: this.form.vat_mode || 'none',
          vendor_id: this.form.vendor_id,
          remark: this.form.remark,
          po_id: this.form.po_id,
          attachment_url: this.form.attachment_url,
          attachment_name: this.form.attachment_name,
          user_name: this.form.user_name,
          items: this.selectedItems
        };

        const res = await axios.post('/api-digital/inventory/receive.php', payload);
        if (res.data.status === 'success') {
          const savedReceiptId = res.data.receipt_id || res.data.id || null;
          this.resetAll();
          await Promise.all([this.fetchItems(), this.fetchReceiptsHistory()]);
          const targetId = savedReceiptId || this.receiptHistory[0]?.id || null;
          const result = await Swal.fire({
            icon: 'success',
            title: 'บันทึกสำเร็จ!',
            text: 'รับเข้าวัสดุเรียบร้อยแล้ว ยอดคงเหลือถูกอัปเดตอัตโนมัติ',
            confirmButtonText: 'ตกลง',
            showDenyButton: Boolean(targetId),
            denyButtonText: '<i class="bi bi-printer me-1"></i> ดู / พิมพ์ใบรับเข้า',
            denyButtonColor: '#0d6efd'
          });
          if (result.isDenied && targetId) {
            this.viewReceiptDetail(targetId, true);
          }
        } else {
          Swal.fire('ข้อผิดพลาด', res.data.message, 'error');
        }
      } catch (err) {
        Swal.fire('ข้อผิดพลาด', 'ระบบขัดข้องระหว่างบันทึก', 'error');
      } finally {
        this.isSubmitting = false;
      }
    },

    // ==========================================
    // AI Delivery Note Scanning Methods
    // ==========================================
    openAIDeliveryModal() {
      if (!this.form.warehouse_id && this.warehouses.length > 0) {
        // Auto-select first active warehouse if not yet chosen
        this.form.warehouse_id = this.warehouses[0].id;
        this.onWarehouseChange();
      }
      this.showAIModal = true;
    },
    closeAIModal() {
      this.showAIModal = false;
      this.isScanning = false;
      this.scanError = '';
    },
    triggerFileInput() {
      if (this.$refs.fileInputRef) {
        this.$refs.fileInputRef.click();
      }
    },
    onFileChange(e) {
      const file = e.target.files?.[0];
      if (file) {
        this.setDeliveryFile(file);
      }
    },
    onFileDrop(e) {
      this.isDragging = false;
      const file = e.dataTransfer?.files?.[0];
      if (file) {
        this.setDeliveryFile(file);
      }
    },
    handlePaste(e) {
      const items = (e.clipboardData || e.originalEvent?.clipboardData)?.items;
      if (!items) return;
      for (const item of items) {
        if (item.type.indexOf('image') !== -1) {
          const blob = item.getAsFile();
          if (blob) {
            this.setDeliveryFile(blob, `pasted-delivery-note-${Date.now()}.png`);
            break;
          }
        }
      }
    },
    setDeliveryFile(file, customName) {
      this.deliveryFile = file;
      if (customName && !file.name) {
        try {
          Object.defineProperty(file, 'name', { value: customName });
        } catch (e) {}
      }
      this.parsedData = null;
      this.scanError = '';

      if (this.previewUrl) {
        URL.revokeObjectURL(this.previewUrl);
        this.previewUrl = null;
      }

      if (file.type && file.type.startsWith('image/')) {
        this.previewUrl = URL.createObjectURL(file);
      }
    },
    clearFile() {
      this.deliveryFile = null;
      if (this.previewUrl) {
        URL.revokeObjectURL(this.previewUrl);
        this.previewUrl = null;
      }
      this.parsedData = null;
      this.scanError = '';
      if (this.$refs.fileInputRef) {
        this.$refs.fileInputRef.value = '';
      }
    },
    formatFileSize(bytes) {
      if (!bytes) return '0 B';
      const k = 1024;
      const sizes = ['B', 'KB', 'MB', 'GB'];
      const i = Math.floor(Math.log(bytes) / Math.log(k));
      return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
    },
    async scanDeliveryNote() {
      if (!this.deliveryFile) {
        this.scanError = 'กรุณาเลือกไฟล์ใบส่งของก่อนดำเนินการ';
        return;
      }

      this.isScanning = true;
      this.scanError = '';

      try {
        const formData = new FormData();
        formData.append('file', this.deliveryFile);
        formData.append('warehouse_id', this.form.warehouse_id || '');

        const res = await axios.post('/api-digital/inventory/parse_delivery_note.php', formData, {
          headers: { 'Content-Type': 'multipart/form-data' }
        });

        if (res.data.status === 'success') {
          this.parsedData = res.data.data;
          this.scanError = '';

          // Auto-select PO in AI modal if already picked in form or recognized by AI
          let matchedPoId = this.form.po_id || '';
          if (!matchedPoId && this.parsedData.po_number) {
            const pNum = String(this.parsedData.po_number).toLowerCase().replace(/[^a-z0-9]/g, '');
            const matchedPO = this.activePOs.find(p =>
              p.po_number.toLowerCase().replace(/[^a-z0-9]/g, '').includes(pNum)
            );
            if (matchedPO) {
              matchedPoId = matchedPO.id;
            }
          }
          this.parsedData.selected_po_id = matchedPoId;

          // Sync matched items with current active catalog in this.items
          if (this.parsedData.items) {
            const invoiceLot = String(this.parsedData.invoice_no || '').trim();
            for (const it of this.parsedData.items) {
              if (!it.lot_number && invoiceLot) {
                it.lot_number = invoiceLot;
              }
              if (it.matched_item_id > 0) {
                const found = this.items.find(m => m.id == it.matched_item_id);
                if (found) {
                  it.matched_item_code = found.item_code;
                  it.matched_item_name = found.item_name;
                  it.matched_unit_id = found.unit_id;
                  it.matched_unit_name = found.unit_name || it.unit_name;
                  it.lot_control = found.lot_control;
                  it.expiry_control = found.expiry_control;
                }
              }
            }
          }
        } else if (res.data.status === 'need_key') {
          this.scanError = res.data.message;
        } else {
          this.scanError = res.data.message || 'เกิดข้อผิดพลาดในการสแกนอ่านเอกสาร';
        }
      } catch (err) {
        console.error('Scan error:', err);
        this.scanError = 'ไม่สามารถติดต่อเซิร์ฟเวอร์ AI ได้: ' + (err.response?.data?.message || err.message);
      } finally {
        this.isScanning = false;
      }
    },
    onItemMatchChange(it) {
      if (it.matched_item_id > 0) {
        const found = this.items.find(m => m.id == it.matched_item_id);
        if (found) {
          it.matched_item_code = found.item_code;
          it.matched_item_name = found.item_name;
          it.matched_unit_id = found.unit_id;
          it.matched_unit_name = found.unit_name || it.unit_name;
          it.lot_control = found.lot_control;
          it.expiry_control = found.expiry_control;
          if (!it.unit_price || it.unit_price <= 0) {
            it.unit_price = parseFloat(found.standard_price) || 0;
          }
        }
      } else {
        it.matched_item_code = '';
        it.matched_item_name = '';
        it.matched_unit_id = 0;
        it.lot_control = 0;
        it.expiry_control = 0;
      }
    },
    toggleSelectAllItems(val) {
      if (this.parsedData?.items) {
        this.parsedData.items.forEach(it => {
          it.selected = val;
        });
      }
    },
    async applyAIDataToReceiveForm() {
      if (!this.parsedData || !this.parsedData.items) return;

      // 1. Header Information
      if (this.isParsedExclVat7) {
        this.form.vat_mode = 'excl7';
      }
      if (this.parsedData.invoice_no && !this.form.invoice_no) {
        this.form.invoice_no = this.parsedData.invoice_no;
      }
      if (this.parsedData.delivery_date) {
        this.form.receipt_date = moment(this.parsedData.delivery_date).format('YYYY-MM-DDTHH:mm');
      }

      // Match Vendor
      if (this.parsedData.vendor_id && !this.form.vendor_id) {
        this.form.vendor_id = this.parsedData.vendor_id;
      } else if (!this.form.vendor_id && this.parsedData.vendor_name) {
        const vName = this.parsedData.vendor_name.toLowerCase();
        const foundV = this.vendors.find(v => 
          v.vendor_name.toLowerCase().includes(vName) || vName.includes(v.vendor_name.toLowerCase())
        );
        if (foundV) {
          this.form.vendor_id = foundV.id;
        }
      }

      // Use selected PO from AI modal (or match by parsed po_number), keeping Delivery Note items
      if (this.parsedData.selected_po_id) {
        this.form.po_id = this.parsedData.selected_po_id;
      } else if (this.parsedData.po_number && !this.form.po_id) {
        const pNum = this.parsedData.po_number.toLowerCase().replace(/[^a-z0-9]/g, '');
        const matchedPO = this.activePOs.find(p => 
          p.po_number.toLowerCase().replace(/[^a-z0-9]/g, '').includes(pNum)
        );
        if (matchedPO) {
          this.form.po_id = matchedPO.id;
        }
      }

      if (this.parsedData.remark && !this.form.remark) {
        this.form.remark = `[นำเข้าจากใบส่งของ AI] ${this.parsedData.remark}`;
      }

      // Attach File
      if (this.parsedData.file_url) {
        this.form.attachment_url = this.parsedData.file_url;
        this.form.attachment_name = this.parsedData.file_name || '';
      }

      // 2. Add Selected Items into Receive List
      let count = 0;
      for (const it of this.parsedData.items) {
        if (!it.selected) continue;

        let itemId = it.matched_item_id || 0;
        let itemCode = '';
        let itemName = it.item_name;
        let unitId = it.matched_unit_id || 0;
        let unitName = it.matched_unit_name || it.unit_name || 'หน่วย';
        let lotControl = it.lot_control || 0;
        let expiryControl = it.expiry_control || 0;

        if (itemId > 0) {
          const m = this.items.find(x => x.id == itemId);
          if (m) {
            itemCode = m.item_code;
            itemName = m.item_name;
            unitId = m.unit_id;
            unitName = m.unit_name || unitName;
            lotControl = m.lot_control;
            expiryControl = m.expiry_control;
          }
        } else {
          itemCode = it.item_code || '';
        }

        this.selectedItems.push({
          item_id: itemId,
          item_code: itemCode,
          item_name: itemName,
          item_name_en: it.item_code || '',
          lot_number: String(it.lot_number || this.parsedData.invoice_no || this.form.receipt_no || '').trim(),
          expiry_date: it.expiry_date || '',
          qty: Number(it.qty) || 1,
          unit_id: unitId,
          unit_name: unitName,
          unit_cost: Number(it.unit_price) || 0,
          lot_control: lotControl,
          expiry_control: expiryControl
        });
        count++;
      }

      // If PO is linked, attach po_item_id for matching items without overwriting Delivery Note items
      if (this.form.po_id) {
        try {
          const poRes = await axios.get(`/api-digital/inventory/po_get.php?id=${this.form.po_id}`);
          if (poRes.data?.status === 'success' && poRes.data.data) {
            const poData = poRes.data.data;
            if (!this.form.vendor_id && poData.vendor_id) {
              this.form.vendor_id = parseInt(poData.vendor_id);
            }
            this.linkSelectedItemsWithPOItems(poData.items || []);
          }
        } catch (err) {
          console.error('Error linking PO items:', err);
        }
      }

      this.closeAIModal();

      Swal.fire({
        icon: 'success',
        title: 'นำเข้ารายการวัสดุสำเร็จ!',
        html: `AI ได้อ่านและนำเข้ารายการวัสดุจากใบส่งของจำนวน <strong>${count}</strong> รายการ ลงในตารางรับเข้าเรียบร้อยแล้ว`,
        timer: 2500,
        showConfirmButton: false
      });
    },

    // ==========================================
    // Excel / CSV Bulk Receive & Opening Stock
    // ==========================================
    openImportModal() {
      if (!this.isAdmin) return;
      if (!this.form.warehouse_id && this.warehouses.length > 0) {
        this.form.warehouse_id = this.warehouses[0].id;
        this.onWarehouseChange();
      }
      this.showImportModal = true;
    },
    closeImportModal() {
      this.showImportModal = false;
    },
    triggerExcelFileInput() {
      if (this.$refs.excelFileInputRef) {
        this.$refs.excelFileInputRef.value = '';
        this.$refs.excelFileInputRef.click();
      }
    },
    clearImportData() {
      this.importFileName = '';
      this.importCsvText = '';
      this.importPreviewRows = [];
    },
    downloadReceiveTemplate() {
      const sampleRows = [
        {
          'รหัสวัสดุ': 'HK0001',
          'ชื่อวัสดุ (จำเป็น)': 'กระดาษทิชชู่ม้วน',
          'เลข Lot': '6810',
          'วันหมดอายุ (YYYY-MM-DD)': '',
          'ราคา/หน่วย': 115,
          'จำนวนรับเข้า (จำเป็น)': 98,
          'หน่วยนับ': 'ม้วน',
          'หมวดหมู่': 'งานบ้านงานครัว',
          'ประเภทวัสดุ': 'วัสดุงานบ้านงานครัว'
        },
        {
          'รหัสวัสดุ': 'OS0001',
          'ชื่อวัสดุ (จำเป็น)': 'กระดาษทำปกสี เอ4',
          'เลข Lot': '6810',
          'วันหมดอายุ (YYYY-MM-DD)': '',
          'ราคา/หน่วย': 100,
          'จำนวนรับเข้า (จำเป็น)': 15,
          'หน่วยนับ': 'รีม',
          'หมวดหมู่': 'สำนักงาน',
          'ประเภทวัสดุ': 'วัสดุสำนักงาน'
        }
      ];
      const ws = XLSX.utils.json_to_sheet(sampleRows);
      ws['!cols'] = [
        { wch: 14 }, { wch: 32 }, { wch: 12 }, { wch: 22 },
        { wch: 14 }, { wch: 20 }, { wch: 12 }, { wch: 20 }, { wch: 22 }
      ];
      const wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, 'Receive_Import');
      XLSX.writeFile(wb, 'แบบฟอร์มรับเข้าคลัง_ยกยอดสต๊อก.xlsx');
    },
    parseCsvText(text) {
      const rows = [];
      let row = [];
      let field = '';
      let inQuotes = false;
      const src = String(text || '').replace(/^\uFEFF/, '');

      for (let i = 0; i < src.length; i++) {
        const ch = src[i];
        if (inQuotes) {
          if (ch === '"' && src[i + 1] === '"') {
            field += '"';
            i++;
          } else if (ch === '"') {
            inQuotes = false;
          } else {
            field += ch;
          }
        } else if (ch === '"') {
          inQuotes = true;
        } else if (ch === ',') {
          row.push(field.trim());
          field = '';
        } else if (ch === '\r' || ch === '\n') {
          if (ch === '\r' && src[i + 1] === '\n') i++;
          row.push(field.trim());
          if (row.some(cell => cell !== '')) rows.push(row);
          row = [];
          field = '';
        } else {
          field += ch;
        }
      }
      row.push(field.trim());
      if (row.some(cell => cell !== '')) rows.push(row);
      return rows;
    },
    onImportFileChange(event) {
      const file = event.target.files?.[0];
      if (!file) return;
      this.importFileName = file.name;

      const isCsv = file.name.toLowerCase().endsWith('.csv');
      const reader = new FileReader();

      reader.onload = (e) => {
        try {
          let matrix = [];
          if (isCsv) {
            matrix = this.parseCsvText(e.target.result);
          } else {
            const data = new Uint8Array(e.target.result);
            const wb = XLSX.read(data, { type: 'array' });
            const firstSheet = wb.Sheets[wb.SheetNames[0]];
            matrix = XLSX.utils.sheet_to_json(firstSheet, { header: 1, defval: '' })
              .filter(r => Array.isArray(r) && r.some(c => String(c ?? '').trim() !== ''));
          }
          this.buildImportPreviewFromMatrix(matrix);
        } catch (err) {
          console.error('Import parse error:', err);
          Swal.fire('อ่านไฟล์ไม่สำเร็จ', 'กรุณาตรวจสอบรูปแบบไฟล์ Excel / CSV อีกครั้ง', 'error');
        }
      };

      if (isCsv) {
        reader.readAsText(file, 'UTF-8');
      } else {
        reader.readAsArrayBuffer(file);
      }
    },
    parsePastedCsv() {
      const matrix = this.parseCsvText(this.importCsvText);
      this.buildImportPreviewFromMatrix(matrix);
    },
    parseImportExpiryDate(rawVal) {
      if (rawVal === null || rawVal === undefined || rawVal === '') return '';

      const toIso = (y, m, d) => {
        let year = Number(y);
        const month = Number(m);
        const day = Number(d);
        if (!Number.isFinite(year) || !Number.isFinite(month) || !Number.isFinite(day)) return '';
        if (year >= 2400 && year <= 2800) {
          year -= 543; // Convert Thai Buddhist Era (พ.ศ.) to CE (ค.ศ.)
        }
        if (year < 1900 || year > 2200 || month < 1 || month > 12 || day < 1 || day > 31) return '';
        return `${String(year).padStart(4, '0')}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
      };

      if (rawVal instanceof Date && !isNaN(rawVal.getTime())) {
        return toIso(rawVal.getFullYear(), rawVal.getMonth() + 1, rawVal.getDate());
      }

      if (typeof rawVal === 'number' && Number.isFinite(rawVal) && rawVal > 1 && rawVal < 200000) {
        const parsed = XLSX.SSF.parse_date_code(rawVal);
        if (parsed && parsed.y && parsed.m && parsed.d) {
          return toIso(parsed.y, parsed.m, parsed.d);
        }
      }

      const str = String(rawVal).trim();
      if (!str) return '';

      // Pure numeric Excel serial stored as string
      if (/^\d{4,6}(\.\d+)?$/.test(str)) {
        const num = Number(str);
        if (num > 1000 && num < 200000) {
          const parsed = XLSX.SSF.parse_date_code(num);
          if (parsed && parsed.y && parsed.m && parsed.d) {
            return toIso(parsed.y, parsed.m, parsed.d);
          }
        }
      }

      // YYYY-MM-DD or YYYY/MM/DD (supports CE & Thai BE)
      let m = str.match(/^(\d{4})[-/.](\d{1,2})[-/.](\d{1,2})(?:\s.*)?$/);
      if (m) return toIso(m[1], m[2], m[3]);

      // D/M/YYYY or DD/MM/YYYY or D-M-YYYY (supports CE & Thai BE e.g. 23/3/2574)
      m = str.match(/^(\d{1,2})[-/.](\d{1,2})[-/.](\d{4})(?:\s.*)?$/);
      if (m) return toIso(m[3], m[2], m[1]);

      return '';
    },
    buildImportPreviewFromMatrix(matrix) {
      if (!matrix || matrix.length === 0) {
        Swal.fire('ไม่พบข้อมูล', 'ไม่พบรายการในไฟล์หรือข้อความที่วาง', 'warning');
        this.importPreviewRows = [];
        return;
      }

      const firstRowStr = matrix[0].map(c => String(c ?? '').trim().toLowerCase());
      const headerKeywords = ['รหัส', 'ชื่อ', 'รายการ', 'จำนวน', 'ราคา', 'หน่วย', 'lot', 'code', 'name', 'qty', 'price', 'unit'];
      const hasHeader = firstRowStr.some(cell => headerKeywords.some(kw => cell.includes(kw)));

      const findColIndex = (headers, aliases, excludeKeywords = []) => {
        // Check each alias in priority order (exact match first, then substring match)
        for (const alias of aliases) {
          for (let i = 0; i < headers.length; i++) {
            const h = headers[i].replace(/\s+/g, '');
            if (excludeKeywords.some(ex => h.includes(ex))) continue;
            if (h === alias) return i;
          }
        }
        for (const alias of aliases) {
          for (let i = 0; i < headers.length; i++) {
            const h = headers[i].replace(/\s+/g, '');
            if (excludeKeywords.some(ex => h.includes(ex))) continue;
            if (h.includes(alias)) return i;
          }
        }
        return -1;
      };

      let colIdx = {
        code: 0,
        name: 1,
        lot: 2,
        exp: 3,
        cost: 4,
        qty: 5,
        unit: 6,
        cat: 7,
        type: 8
      };

      let dataRows = matrix;
      if (hasHeader) {
        const normHeaders = firstRowStr;
        colIdx = {
          code: findColIndex(normHeaders, ['รหัสวัสดุ', 'รหัสยา', 'รหัสสินค้า', 'item_code', 'รหัส', 'code']),
          name: findColIndex(normHeaders, ['ชื่อวัสดุ', 'ชื่อยา', 'ชื่อสินค้า', 'item_name', 'รายการ', 'name']),
          lot: findColIndex(normHeaders, ['เลขlot', 'lot_number', 'lot', 'ล็อต']),
          exp: findColIndex(normHeaders, ['วันหมดอายุ', 'expiry', 'exp', 'หมดอายุ']),
          cost: findColIndex(normHeaders, ['ราคา/หน่วย', 'ราคาต่อหน่วย', 'ราคา', 'unit_cost', 'cost', 'price']),
          qty: findColIndex(normHeaders, ['จำนวนรับเข้า', 'จำนวน', 'qty', 'quantity']),
          unit: findColIndex(normHeaders, ['หน่วยนับ', 'unit_name', 'uom', 'หน่วย', 'unit'], ['ราคา', 'price', 'cost']),
          cat: findColIndex(normHeaders, ['หมวดหมู่', 'category', 'หมวด']),
          type: findColIndex(normHeaders, ['ประเภทวัสดุ', 'ประเภทพัสดุ', 'item_type', 'ประเภท', 'type'])
        };
        dataRows = matrix.slice(1);
      }

      const parsed = [];
      for (const cols of dataRows) {
        const getVal = (idx) => (idx >= 0 && idx < cols.length ? String(cols[idx] ?? '').trim() : '');
        const itemCode = getVal(colIdx.code);
        const itemName = getVal(colIdx.name);
        if (!itemCode && !itemName) continue;

        const lotNumber = getVal(colIdx.lot);
        const expRawVal = colIdx.exp >= 0 && colIdx.exp < cols.length ? cols[colIdx.exp] : '';
        const expiryDate = this.parseImportExpiryDate(expRawVal);
        const unitCost = parseFloat(getVal(colIdx.cost).replace(/,/g, '')) || 0;
        const qtyVal = parseFloat(getVal(colIdx.qty).replace(/,/g, ''));
        const qty = Number.isFinite(qtyVal) ? qtyVal : 0;
        const unitName = getVal(colIdx.unit) || 'หน่วย';
        const categoryName = getVal(colIdx.cat);
        const itemTypeName = getVal(colIdx.type);

        let matched = null;
        if (itemCode) {
          matched = this.items.find(m => String(m.item_code || '').toLowerCase() === itemCode.toLowerCase());
        } else if (itemName) {
          matched = this.items.find(m => String(m.item_name || '').trim().toLowerCase() === itemName.toLowerCase());
        }

        parsed.push({
          selected: qty > 0 || this.importIncludeZeroQty,
          item_id: matched ? matched.id : 0,
          matched_item_id: matched ? matched.id : 0,
          item_code: matched ? matched.item_code : itemCode,
          item_name: matched ? matched.item_name : (itemName || itemCode),
          item_name_en: '',
          lot_number: lotNumber,
          expiry_date: expiryDate,
          unit_cost: unitCost,
          qty,
          unit_id: matched ? matched.unit_id : 0,
          unit_name: matched ? (matched.unit_name || unitName) : unitName,
          category_name: categoryName,
          item_type_name: itemTypeName,
          lot_control: matched ? matched.lot_control : (lotNumber ? 1 : 0),
          expiry_control: matched ? matched.expiry_control : (expiryDate ? 1 : 0)
        });
      }

      if (parsed.length === 0) {
        Swal.fire('ไม่พบรายการที่ใช้งานได้', 'กรุณาตรวจสอบว่ามีชื่อวัสดุและจำนวนในคอลัมน์ที่ถูกต้อง', 'warning');
      }
      this.importPreviewRows = parsed;
    },
    onToggleIncludeZeroQty() {
      this.importPreviewRows.forEach(r => {
        if (Number(r.qty) <= 0) {
          r.selected = this.importIncludeZeroQty;
        }
      });
    },
    toggleSelectAllImport(val) {
      this.importPreviewRows.forEach(r => {
        r.selected = val;
      });
    },
    applyImportRowsToReceiveForm() {
      const chosen = this.importPreviewRows.filter(r => r.selected);
      if (chosen.length === 0) return;

      if (this.importMarkAsOpening) {
        if (String(this.form.receipt_no || '').startsWith('RC-')) {
          this.form.receipt_no = `OPEN-${moment().format('YYMMDDHHmm')}`;
        }
        if (!this.form.remark) {
          this.form.remark = 'ยกยอดคงเหลือเข้าคลัง (Import Excel/CSV)';
        }
      }

      chosen.forEach(r => {
        this.selectedItems.push({
          item_id: r.item_id,
          item_code: r.item_code,
          item_name: r.item_name,
          item_name_en: r.item_name_en,
          lot_number: r.lot_number,
          expiry_date: r.expiry_date,
          qty: r.qty,
          unit_id: r.unit_id,
          unit_name: r.unit_name,
          unit_cost: r.unit_cost,
          category_name: r.category_name,
          item_type_name: r.item_type_name,
          lot_control: r.lot_control,
          expiry_control: r.expiry_control
        });
      });

      this.closeImportModal();
      Swal.fire({
        icon: 'success',
        title: 'นำเข้ารายการเรียบร้อย',
        html: `เพิ่มรายการลงตารางเตรียมรับเข้าแล้ว <strong>${chosen.length}</strong> รายการ<br/><small class="text-muted">กรุณาตรวจสอบข้อมูลและกด "ยืนยันบันทึกรับเข้าคลัง" ด้านล่าง</small>`,
        timer: 2800,
        showConfirmButton: false
      });
    }
  }
};
</script>

<style scoped>
.dropdown-item-custom {
  cursor: pointer;
}
.dropdown-item-custom:hover {
  background-color: #f8f9fa;
}
.pointer-events-none {
  pointer-events: none;
}
.bg-gradient-ai {
  background: linear-gradient(135deg, #0d6efd 0%, #6610f2 100%);
}
.upload-dropzone {
  transition: all 0.25s ease;
  min-height: 220px;
}
.upload-dropzone:hover {
  border-color: #0d6efd !important;
  background-color: #f8faff !important;
}
.cursor-pointer {
  cursor: pointer;
}
.border-dashed {
  border-style: dashed !important;
}
</style>
