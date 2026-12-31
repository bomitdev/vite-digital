<template>
  <div class="page-container min-vh-100 bg-light py-4">
    <div class="container-fluid px-3 px-md-4">
      <!-- Header -->
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
              <li class="breadcrumb-item"><router-link to="/home-backoffice">หน้าหลัก</router-link></li>
              <li class="breadcrumb-item"><router-link to="/inventory-dashboard">Inventory Dashboard</router-link></li>
              <li class="breadcrumb-item active" aria-current="page">คืนวัสดุเข้าคลัง</li>
            </ol>
          </nav>
          <h2 class="fw-bold text-dark mb-0">
            <i class="bi bi-arrow-return-left me-2 text-primary"></i>ระบบคืนวัสดุเข้าคลัง (Return)
          </h2>
          <small class="text-muted">บันทึกรับคืนของเหลือใช้ / ใกล้หมดอายุ / ชำรุด กลับเข้าสต๊อกคลังพร้อมอัปเดตยอดคงเหลืออัตโนมัติ</small>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-outline-secondary rounded-pill fw-bold shadow-sm px-3" @click="$emit('back-to-dashboard')">
            <i class="bi bi-arrow-left me-1"></i>ย้อนกลับ
          </button>
        </div>
      </div>

      <!-- Main Table Card -->
      <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white border-bottom p-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="d-flex align-items-center gap-2">
            <h5 class="fw-bold mb-0">รายการรับคืนวัสดุ (Return In)</h5>
            <span class="badge bg-primary-subtle text-primary rounded-pill px-2">{{ returns.length }} ใบ</span>
          </div>
          <div class="d-flex gap-2">
            <button class="btn btn-outline-secondary btn-sm rounded-pill px-3" @click="fetchReturns" :disabled="loading">
              <i class="bi bi-arrow-clockwise me-1"></i>รีเฟรช
            </button>
            <button class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm fw-bold" @click="openCreateModal">
              <i class="bi bi-plus-lg me-1"></i> บันทึกรับคืนวัสดุ
            </button>
          </div>
        </div>
        <div class="card-body p-0">
          <div v-if="loading" class="text-center py-5 text-muted">
            <div class="spinner-border text-primary spinner-border-sm me-2"></div>กำลังโหลดข้อมูล...
          </div>
          <div v-else class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light text-muted small">
                <tr>
                  <th class="ps-4">เลขที่รับคืน</th>
                  <th>วันที่รับคืน</th>
                  <th>คืนเข้าคลัง</th>
                  <th>หน่วยงานที่คืน</th>
                  <th>เหตุผล</th>
                  <th class="text-center">จำนวนรายการ</th>
                  <th class="text-end">มูลค่ารวม (บาท)</th>
                  <th class="text-center">สถานะ</th>
                  <th class="text-center pe-4">รายละเอียด</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="returns.length === 0">
                  <td colspan="9" class="text-center py-5 text-muted">
                    <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                    ยังไม่มีรายการรับคืนในคลังนี้
                  </td>
                </tr>
                <tr v-for="r in returns" :key="r.id">
                  <td class="ps-4 fw-bold font-monospace text-primary">{{ r.return_no }}</td>
                  <td class="text-nowrap small">{{ formatDateTime(r.return_date) }}</td>
                  <td><span class="badge bg-primary-subtle text-primary">{{ r.warehouse_name || '-' }}</span></td>
                  <td class="fw-semibold">{{ r.return_from || '-' }}</td>
                  <td class="small text-muted">{{ r.reason || '-' }}</td>
                  <td class="text-center"><span class="badge bg-light text-dark border rounded-pill">{{ r.item_count || 0 }} รายการ</span></td>
                  <td class="text-end fw-bold text-success">{{ formatCurrency(r.total_value) }}</td>
                  <td class="text-center"><span class="badge bg-success-subtle text-success rounded-pill px-2">{{ r.status }}</span></td>
                  <td class="text-center pe-4">
                    <button class="btn btn-sm btn-outline-primary rounded-pill px-3" @click="viewDetail(r.id)">
                      <i class="bi bi-eye me-1"></i>ดูรายการ
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- CREATE RETURN MODAL -->
    <div v-if="showCreateModal" class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5); z-index: 1060;">
      <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header bg-primary text-white border-0 px-4 py-3">
            <h5 class="modal-title fw-bold mb-0"><i class="bi bi-arrow-return-left me-2"></i>บันทึกรับคืนวัสดุเข้าคลัง</h5>
            <button type="button" class="btn-close btn-close-white" @click="showCreateModal = false"></button>
          </div>
          <div class="modal-body p-4">
            <!-- Header info -->
            <div class="row g-3 mb-4">
              <div class="col-md-3">
                <label class="form-label small fw-bold">วันที่รับคืน <span class="text-danger">*</span></label>
                <input type="date" class="form-control" v-model="form.return_date" />
              </div>
              <div class="col-md-5">
                <label class="form-label small fw-bold">หน่วยงานที่คืน (From) <span class="text-danger">*</span></label>
                <input type="text" class="form-control" v-model="form.return_from" list="returnDeptOptions" placeholder="เช่น OPD, ER, ตึกผู้ป่วยใน..." />
                <datalist id="returnDeptOptions">
                  <option v-for="d in departments" :key="d.id || d.name" :value="d.name"></option>
                </datalist>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-bold">เหตุผลที่คืน</label>
                <input type="text" class="form-control" v-model="form.reason" list="returnReasonOptions" placeholder="เช่น เหลือใช้, ใกล้หมดอายุ, ชำรุด" />
                <datalist id="returnReasonOptions">
                  <option value="เหลือใช้"></option>
                  <option value="ใกล้หมดอายุ"></option>
                  <option value="เบิกเกิน / เบิกผิด"></option>
                  <option value="ชำรุด / เสื่อมสภาพ"></option>
                </datalist>
              </div>
            </div>

            <!-- Add item box -->
            <div class="bg-light border rounded-3 p-3 mb-4">
              <h6 class="fw-bold mb-3"><i class="bi bi-plus-circle text-primary me-1"></i>เพิ่มรายการวัสดุ/ยาที่รับคืน</h6>
              <div class="row g-2 align-items-end">
                <div class="col-md-4 position-relative">
                  <label class="form-label small mb-1">ค้นหารหัส/ชื่อวัสดุ</label>
                  <input
                    type="text"
                    class="form-control form-control-sm"
                    v-model="itemSearch"
                    placeholder="พิมพ์ชื่อหรือรหัส..."
                    @focus="showItemDropdown = true"
                  />
                  <div
                    v-if="showItemDropdown"
                    class="position-absolute w-100 bg-white border rounded shadow mt-1"
                    style="max-height: 220px; overflow-y: auto; z-index: 1070;"
                  >
                    <div class="p-1 px-2 border-bottom bg-light d-flex justify-content-end">
                      <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" @click="showItemDropdown = false">ปิด</button>
                    </div>
                    <div v-if="filteredCatalogItems.length === 0" class="p-2 text-muted small text-center">ไม่พบรายการ</div>
                    <div
                      v-for="it in filteredCatalogItems"
                      :key="it.id"
                      class="p-2 border-bottom small return-dropdown-item"
                      @click="pickCatalogItem(it)"
                    >
                      <span class="fw-bold text-primary">[{{ it.item_code }}]</span> {{ it.item_name }}
                      <span class="text-muted">({{ it.unit_name || 'หน่วย' }})</span>
                    </div>
                  </div>
                </div>
                <div class="col-md-2">
                  <label class="form-label small mb-1">เลข Lot</label>
                  <input type="text" class="form-control form-control-sm" v-model="draft.lot_number" placeholder="เช่น RETURN" />
                </div>
                <div class="col-md-2">
                  <label class="form-label small mb-1">วันหมดอายุ</label>
                  <input type="date" class="form-control form-control-sm" v-model="draft.expiry_date" />
                </div>
                <div class="col-md-1">
                  <label class="form-label small mb-1">จำนวน</label>
                  <input type="number" step="any" min="0.01" class="form-control form-control-sm text-end" v-model.number="draft.qty" />
                </div>
                <div class="col-md-2">
                  <label class="form-label small mb-1">ราคา/หน่วย</label>
                  <input type="number" step="any" min="0" class="form-control form-control-sm text-end" v-model.number="draft.unit_cost" />
                </div>
                <div class="col-md-1">
                  <button type="button" class="btn btn-primary btn-sm w-100 fw-bold" @click="addDraftItem" :disabled="!draft.item_id || draft.qty <= 0">
                    <i class="bi bi-plus-lg"></i> เพิ่ม
                  </button>
                </div>
              </div>
            </div>

            <!-- Selected items table -->
            <div class="table-responsive border rounded-3">
              <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light small">
                  <tr>
                    <th class="ps-3">#</th>
                    <th>รหัส</th>
                    <th>ชื่อรายการ</th>
                    <th>Lot</th>
                    <th>วันหมดอายุ</th>
                    <th class="text-end">จำนวน</th>
                    <th class="text-end">ราคา/หน่วย</th>
                    <th class="text-end">รวมเป็นเงิน</th>
                    <th class="text-center">ลบ</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-if="form.items.length === 0">
                    <td colspan="9" class="text-center py-4 text-muted small">ยังไม่ได้เพิ่มรายการรับคืน</td>
                  </tr>
                  <tr v-for="(it, idx) in form.items" :key="idx">
                    <td class="ps-3 text-muted small">{{ idx + 1 }}</td>
                    <td><code>{{ it.item_code }}</code></td>
                    <td class="fw-semibold">{{ it.item_name }}</td>
                    <td class="small font-monospace">{{ it.lot_number || '-' }}</td>
                    <td class="small">{{ it.expiry_date || '-' }}</td>
                    <td class="text-end fw-bold text-success">+{{ formatNumber(it.qty) }} {{ it.unit_name }}</td>
                    <td class="text-end">{{ formatCurrency(it.unit_cost) }}</td>
                    <td class="text-end fw-bold">{{ formatCurrency(it.qty * it.unit_cost) }}</td>
                    <td class="text-center">
                      <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" @click="form.items.splice(idx, 1)">
                        <i class="bi bi-trash"></i>
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
          <div class="modal-footer bg-light border-top px-4 py-3 d-flex justify-content-between">
            <div class="fw-bold">รวมมูลค่ารับคืน: <span class="text-success fs-5">{{ formatCurrency(totalDraftValue) }}</span> บาท</div>
            <div class="d-flex gap-2">
              <button type="button" class="btn btn-secondary rounded-pill px-4" @click="showCreateModal = false">ยกเลิก</button>
              <button type="button" class="btn btn-success rounded-pill px-4 fw-bold" @click="submitReturn" :disabled="submitting || form.items.length === 0">
                <span v-if="submitting" class="spinner-border spinner-border-sm me-1"></span>
                <i v-else class="bi bi-check-lg me-1"></i>ยืนยันบันทึกรับคืนเข้าคลัง
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- DETAIL MODAL -->
    <div v-if="showDetailModal && activeDetail" class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5); z-index: 1060;">
      <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header bg-white border-bottom px-4 py-3">
            <div>
              <h5 class="modal-title fw-bold mb-0">รายละเอียดใบรับคืน: <span class="text-primary font-monospace">{{ activeDetail.return_no }}</span></h5>
              <small class="text-muted">จาก: {{ activeDetail.return_from }} | เหตุผล: {{ activeDetail.reason || '-' }} | วันที่: {{ formatDateTime(activeDetail.return_date) }}</small>
            </div>
            <button type="button" class="btn-close" @click="showDetailModal = false"></button>
          </div>
          <div class="modal-body p-0">
            <table class="table table-hover align-middle mb-0 small">
              <thead class="table-light">
                <tr>
                  <th class="ps-4">#</th>
                  <th>รหัส</th>
                  <th>รายการ</th>
                  <th>Lot</th>
                  <th>วันหมดอายุ</th>
                  <th class="text-end">จำนวน</th>
                  <th class="text-end pe-4">มูลค่า</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(it, idx) in (activeDetail.items || [])" :key="it.id || idx">
                  <td class="ps-4 text-muted">{{ idx + 1 }}</td>
                  <td><code>{{ it.item_code }}</code></td>
                  <td class="fw-semibold">{{ it.item_name }}</td>
                  <td class="font-monospace">{{ it.lot_number || '-' }}</td>
                  <td>{{ it.expiry_date || '-' }}</td>
                  <td class="text-end fw-bold text-success">+{{ formatNumber(it.qty) }} {{ it.unit_name }}</td>
                  <td class="text-end pe-4 fw-bold">{{ formatCurrency(Number(it.qty) * Number(it.unit_cost)) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="modal-footer bg-light border-top">
            <button type="button" class="btn btn-secondary rounded-pill px-4" @click="showDetailModal = false">ปิด</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import Swal from 'sweetalert2';

export default {
  name: 'ReturnDashboard',
  props: ['warehouseId'],
  emits: ['back-to-dashboard'],
  data() {
    return {
      loading: false,
      submitting: false,
      returns: [],
      catalogItems: [],
      departments: [],
      showCreateModal: false,
      showDetailModal: false,
      activeDetail: null,
      itemSearch: '',
      showItemDropdown: false,
      form: {
        return_date: new Date().toISOString().split('T')[0],
        return_from: '',
        reason: 'เหลือใช้',
        items: []
      },
      draft: {
        item_id: 0,
        item_code: '',
        item_name: '',
        unit_name: '',
        lot_number: '',
        expiry_date: '',
        qty: 1,
        unit_cost: 0
      }
    };
  },
  computed: {
    activeWarehouseId() {
      return Number(this.warehouseId || localStorage.getItem('selected_warehouse_id') || 0);
    },
    filteredCatalogItems() {
      const q = (this.itemSearch || '').trim().toLowerCase();
      if (!q) return this.catalogItems.slice(0, 40);
      return this.catalogItems
        .filter(
          (i) =>
            String(i.item_code || '').toLowerCase().includes(q) ||
            String(i.item_name || '').toLowerCase().includes(q)
        )
        .slice(0, 40);
    },
    totalDraftValue() {
      return this.form.items.reduce((sum, it) => sum + Number(it.qty || 0) * Number(it.unit_cost || 0), 0);
    }
  },
  watch: {
    warehouseId() {
      this.fetchReturns();
      this.fetchCatalogItems();
    }
  },
  mounted() {
    this.fetchReturns();
    this.fetchCatalogItems();
    this.fetchDepartments();
  },
  methods: {
    formatCurrency(v) {
      return Number(v || 0).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    },
    formatNumber(v) {
      return Number(v || 0).toLocaleString('th-TH');
    },
    formatDateTime(str) {
      if (!str) return '-';
      const d = new Date(String(str).replace(' ', 'T'));
      if (isNaN(d.getTime())) return str;
      return d.toLocaleDateString('th-TH') + ' ' + d.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' });
    },
    async fetchReturns() {
      this.loading = true;
      try {
        const wh = this.activeWarehouseId;
        const url = wh ? `/api-digital/inventory/returns.php?warehouse_id=${wh}` : '/api-digital/inventory/returns.php';
        const res = await axios.get(url);
        if (res.data?.status === 'success') {
          this.returns = res.data.data || [];
        }
      } catch (err) {
        console.error('Failed to fetch returns:', err);
      } finally {
        this.loading = false;
      }
    },
    async fetchCatalogItems() {
      const wh = this.activeWarehouseId;
      if (!wh) return;
      try {
        const res = await axios.get(`/api-digital/inventory/items.php?warehouse_id=${wh}`);
        if (res.data?.status === 'success') {
          this.catalogItems = (res.data.data || []).filter((i) => Number(i.active) === 1);
        }
      } catch (err) {
        console.error(err);
      }
    },
    async fetchDepartments() {
      try {
        const res = await axios.get('/api-hosoffice/departments.php').catch(() => null);
        if (res?.data?.status === 'success' && Array.isArray(res.data.data)) {
          this.departments = res.data.data.map((d) => ({
            id: d.id || d.HR_DEPARTMENT_SUB_ID,
            name: d.name || d.HR_DEPARTMENT_SUB_NAME
          }));
        }
      } catch (err) {
        // ignore
      }
    },
    openCreateModal() {
      this.form = {
        return_date: new Date().toISOString().split('T')[0],
        return_from: '',
        reason: 'เหลือใช้',
        items: []
      };
      this.resetDraft();
      this.showCreateModal = true;
    },
    resetDraft() {
      this.itemSearch = '';
      this.showItemDropdown = false;
      this.draft = {
        item_id: 0,
        item_code: '',
        item_name: '',
        unit_name: '',
        lot_number: '',
        expiry_date: '',
        qty: 1,
        unit_cost: 0
      };
    },
    pickCatalogItem(it) {
      this.draft.item_id = it.id;
      this.draft.item_code = it.item_code;
      this.draft.item_name = it.item_name;
      this.draft.unit_name = it.unit_name || 'หน่วย';
      this.draft.unit_cost = Number(it.last_purchase_price || it.standard_price || 0);
      this.itemSearch = `[${it.item_code}] ${it.item_name}`;
      this.showItemDropdown = false;
    },
    addDraftItem() {
      if (!this.draft.item_id || Number(this.draft.qty) <= 0) return;
      this.form.items.push({ ...this.draft });
      this.resetDraft();
    },
    async submitReturn() {
      if (!this.form.return_from.trim()) {
        return Swal.fire('ข้อมูลไม่ครบ', 'กรุณาระบุหน่วยงานที่คืน', 'warning');
      }
      if (this.form.items.length === 0) {
        return Swal.fire('ข้อมูลไม่ครบ', 'กรุณาเพิ่มรายการที่รับคืนอย่างน้อย 1 รายการ', 'warning');
      }
      this.submitting = true;
      try {
        const userName = localStorage.getItem('user_fullname') || localStorage.getItem('username') || 'เจ้าหน้าที่';
        const res = await axios.post('/api-digital/inventory/returns.php', {
          warehouse_id: this.activeWarehouseId,
          return_date: this.form.return_date,
          return_from: this.form.return_from.trim(),
          reason: this.form.reason.trim(),
          user_name: userName,
          items: this.form.items
        });
        if (res.data?.status === 'success') {
          this.showCreateModal = false;
          await Swal.fire({ icon: 'success', title: 'บันทึกรับคืนสำเร็จ!', text: res.data.message, timer: 1800, showConfirmButton: false });
          await this.fetchReturns();
        } else {
          Swal.fire('ข้อผิดพลาด', res.data?.message || 'บันทึกไม่สำเร็จ', 'error');
        }
      } catch (err) {
        Swal.fire('ข้อผิดพลาด', err.response?.data?.message || err.message, 'error');
      } finally {
        this.submitting = false;
      }
    },
    async viewDetail(id) {
      try {
        const res = await axios.get(`/api-digital/inventory/returns.php?id=${id}`);
        if (res.data?.status === 'success') {
          this.activeDetail = res.data.data;
          this.showDetailModal = true;
        }
      } catch (err) {
        Swal.fire('ข้อผิดพลาด', 'ไม่สามารถโหลดรายละเอียดได้', 'error');
      }
    }
  }
};
</script>

<style scoped>
.return-dropdown-item {
  cursor: pointer;
}
.return-dropdown-item:hover {
  background-color: #f0f4ff;
}
</style>
