<template>
  <div class="container py-4">
    <div class="card border-0 shadow-sm rounded-4 mb-4">
      <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3">
          <div
            class="d-flex align-items-center justify-content-center rounded-3 text-purple"
            style="width: 48px; height: 48px; background: rgba(111, 66, 193, 0.12)"
          >
            <i class="bi bi-images fs-3"></i>
          </div>
          <div>
            <h2 class="h4 mb-0 fw-bold text-purple">ตั้งค่าภาพสไลด์หน้าแรก</h2>
            <div class="text-muted small">
              อัปโหลด จัดลำดับ และเปิด/ปิดการแสดงผลแบนเนอร์หน้าแรก (เฉพาะ Admin)
            </div>
          </div>
        </div>
        <div class="d-flex gap-2">
          <button
            type="button"
            class="btn btn-outline-primary rounded-pill px-3 fw-semibold"
            @click="$router.push('/')"
          >
            <i class="bi bi-eye me-1"></i> ดูหน้าแรก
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
    </div>

    <!-- Upload New Banner -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
      <div class="card-body p-4">
        <h6 class="fw-bold text-dark mb-3">
          <i class="bi bi-cloud-arrow-up me-2 text-primary"></i>เพิ่มภาพสไลด์ใหม่
        </h6>
        <div class="row g-3 align-items-end">
          <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">ชื่อ/คำอธิบายภาพ (ไม่บังคับ)</label>
            <input
              type="text"
              class="form-control"
              v-model="newTitle"
              placeholder="เช่น แบนเนอร์ประชาสัมพันธ์..."
            />
          </div>
          <div class="col-md-5">
            <label class="form-label small fw-semibold mb-1">
              เลือกไฟล์รูปภาพ (JPG, PNG, WEBP — ระบบย่อขนาดอัตโนมัติ)
            </label>
            <input
              ref="fileInput"
              type="file"
              class="form-control"
              accept="image/*"
              @change="onFileSelected"
            />
          </div>
          <div class="col-md-2 d-grid">
            <button
              type="button"
              class="btn btn-primary fw-semibold"
              :disabled="!selectedFile || uploading"
              @click="uploadBanner"
            >
              <span v-if="uploading" class="spinner-border spinner-border-sm me-1"></span>
              <i v-else class="bi bi-upload me-1"></i> อัปโหลด
            </button>
          </div>
        </div>
        <div v-if="previewUrl" class="mt-3">
          <div class="small text-muted mb-1">ตัวอย่างภาพที่เลือก:</div>
          <img :src="previewUrl" alt="preview" class="rounded-3 border shadow-sm" style="max-height: 160px" />
        </div>
      </div>
    </div>

    <!-- Existing Banners List -->
    <div class="card border-0 shadow-sm rounded-4">
      <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <h6 class="fw-bold text-dark mb-0">
            รายการภาพที่ตั้งค่าไว้ ({{ allBanners.length }} ภาพ)
          </h6>
          <span class="text-muted small">
            * หากยังไม่มีภาพที่เปิดใช้งาน ระบบจะแสดงภาพเริ่มต้น 3 ภาพโดยอัตโนมัติ
          </span>
        </div>

        <div v-if="loading" class="text-center py-5 text-muted">
          <div class="spinner-border text-primary me-2"></div> กำลังโหลดรายการภาพ...
        </div>

        <div v-else-if="allBanners.length === 0" class="text-center py-5 text-muted bg-light rounded-3">
          ยังไม่มีภาพที่อัปโหลด (หน้าแรกกำลังแสดงภาพเริ่มต้นของระบบ)
        </div>

        <div v-else class="list-group">
          <div
            v-for="(item, idx) in allBanners"
            :key="item.id"
            class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-3 py-3"
          >
            <div class="d-flex align-items-center gap-3" style="min-width: 0">
              <img
                :src="item.image_url"
                alt="banner"
                class="rounded border object-fit-cover"
                style="width: 140px; height: 78px"
              />
              <div style="min-width: 0">
                <div class="fw-bold text-dark text-truncate" style="max-width: 320px">
                  {{ item.title || 'ภาพสไลด์ #' + (idx + 1) }}
                </div>
                <div class="text-muted small">ลำดับที่ {{ idx + 1 }}</div>
              </div>
            </div>

            <div class="d-flex align-items-center gap-2">
              <div class="form-check form-switch mb-0 me-2">
                <input
                  class="form-check-input"
                  type="checkbox"
                  role="switch"
                  :id="'bannerSwitch-' + item.id"
                  :checked="Number(item.is_active) === 1"
                  @change="toggleBanner(item)"
                />
                <label class="form-check-label fw-semibold small" :for="'bannerSwitch-' + item.id">
                  {{ Number(item.is_active) === 1 ? 'แสดงอยู่' : 'ซ่อนอยู่' }}
                </label>
              </div>

              <button
                type="button"
                class="btn btn-sm btn-outline-secondary"
                :disabled="idx === 0"
                @click="moveBanner(idx, -1)"
                title="เลื่อนขึ้น"
              >
                <i class="bi bi-arrow-up"></i>
              </button>
              <button
                type="button"
                class="btn btn-sm btn-outline-secondary"
                :disabled="idx === allBanners.length - 1"
                @click="moveBanner(idx, 1)"
                title="เลื่อนลง"
              >
                <i class="bi bi-arrow-down"></i>
              </button>
              <button
                type="button"
                class="btn btn-sm btn-outline-danger"
                @click="deleteBanner(item)"
                title="ลบภาพ"
              >
                <i class="bi bi-trash"></i>
              </button>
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

export default {
  name: 'HomeBannerSettingsView',
  data() {
    return {
      allBanners: [],
      loading: false,
      uploading: false,
      newTitle: '',
      selectedFile: null,
      previewUrl: ''
    };
  },
  mounted() {
    this.fetchAllBanners();
  },
  methods: {
    authHeaders() {
      const token = localStorage.getItem('user_token');
      return token ? { Authorization: `Bearer ${token}` } : {};
    },
    async fetchAllBanners() {
      this.loading = true;
      try {
        const res = await axios.get('/api-digital/home_banners.php?all=1');
        if (res.data?.status === 'success' && Array.isArray(res.data.data)) {
          this.allBanners = res.data.data;
        }
      } catch (e) {
        console.error('fetchAllBanners error:', e);
      } finally {
        this.loading = false;
      }
    },
    onFileSelected(e) {
      const file = e.target.files?.[0] || null;
      this.selectedFile = file;
      if (this.previewUrl) {
        URL.revokeObjectURL(this.previewUrl);
        this.previewUrl = '';
      }
      if (file) {
        this.previewUrl = URL.createObjectURL(file);
      }
    },
    compressImageIfNeeded(file, maxWidth = 1920, quality = 0.88) {
      return new Promise((resolve) => {
        if (!file || file.type === 'image/gif' || file.size <= 2 * 1024 * 1024) {
          resolve(file);
          return;
        }
        const img = new Image();
        const url = URL.createObjectURL(file);
        img.onload = () => {
          URL.revokeObjectURL(url);
          let { width, height } = img;
          if (width > maxWidth) {
            height = Math.round((height * maxWidth) / width);
            width = maxWidth;
          }
          const canvas = document.createElement('canvas');
          canvas.width = width;
          canvas.height = height;
          const ctx = canvas.getContext('2d');
          ctx.drawImage(img, 0, 0, width, height);
          const outType = file.type === 'image/png' ? 'image/jpeg' : file.type || 'image/jpeg';
          canvas.toBlob(
            (blob) => {
              if (!blob || blob.size >= file.size) {
                resolve(file);
              } else {
                const baseName = file.name.replace(/\.[^.]+$/, '');
                const ext = outType === 'image/webp' ? 'webp' : 'jpg';
                resolve(new File([blob], `${baseName}.${ext}`, { type: outType }));
              }
            },
            outType,
            quality
          );
        };
        img.onerror = () => {
          URL.revokeObjectURL(url);
          resolve(file);
        };
        img.src = url;
      });
    },
    async uploadBanner() {
      if (!this.selectedFile) return;
      this.uploading = true;
      try {
        const fileToUpload = await this.compressImageIfNeeded(this.selectedFile);
        const fd = new FormData();
        fd.append('action', 'upload');
        fd.append('title', this.newTitle || '');
        fd.append('image', fileToUpload);

        const res = await axios.post('/api-digital/home_banners.php', fd, {
          headers: {
            ...this.authHeaders(),
            'Content-Type': 'multipart/form-data'
          }
        });
        if (res.data?.status === 'success') {
          this.newTitle = '';
          this.selectedFile = null;
          if (this.previewUrl) {
            URL.revokeObjectURL(this.previewUrl);
            this.previewUrl = '';
          }
          if (this.$refs.fileInput) this.$refs.fileInput.value = '';
          await this.fetchAllBanners();
          Swal.fire({
            icon: 'success',
            title: 'อัปโหลดภาพเรียบร้อยแล้ว',
            timer: 1300,
            showConfirmButton: false
          });
        } else {
          Swal.fire('ไม่สำเร็จ', res.data?.message || 'อัปโหลดไม่สำเร็จ', 'error');
        }
      } catch (err) {
        Swal.fire('ไม่สำเร็จ', err.response?.data?.message || 'เกิดข้อผิดพลาดในการอัปโหลด', 'error');
      } finally {
        this.uploading = false;
      }
    },
    async toggleBanner(item) {
      const nextActive = Number(item.is_active) === 1 ? 0 : 1;
      try {
        const res = await axios.post(
          '/api-digital/home_banners.php',
          { action: 'toggle', id: item.id, is_active: nextActive },
          { headers: this.authHeaders() }
        );
        if (res.data?.status === 'success') {
          item.is_active = nextActive;
        }
      } catch (err) {
        Swal.fire('ไม่สำเร็จ', 'ไม่สามารถเปลี่ยนสถานะได้', 'error');
      }
    },
    async moveBanner(idx, dir) {
      const target = idx + dir;
      if (target < 0 || target >= this.allBanners.length) return;
      const arr = [...this.allBanners];
      const [moved] = arr.splice(idx, 1);
      arr.splice(target, 0, moved);
      this.allBanners = arr;
      try {
        await axios.post(
          '/api-digital/home_banners.php',
          { action: 'reorder', ids: arr.map((b) => b.id) },
          { headers: this.authHeaders() }
        );
      } catch (err) {
        Swal.fire('ไม่สำเร็จ', 'ไม่สามารถจัดลำดับได้', 'error');
      }
    },
    async deleteBanner(item) {
      const conf = await Swal.fire({
        title: 'ยืนยันการลบภาพ?',
        text: item.title || 'ต้องการลบภาพสไลด์นี้ใช่หรือไม่',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'ลบภาพ',
        cancelButtonText: 'ยกเลิก'
      });
      if (!conf.isConfirmed) return;

      try {
        const res = await axios.post(
          '/api-digital/home_banners.php',
          { action: 'delete', id: item.id },
          { headers: this.authHeaders() }
        );
        if (res.data?.status === 'success') {
          await this.fetchAllBanners();
        }
      } catch (err) {
        Swal.fire('ไม่สำเร็จ', 'ไม่สามารถลบภาพได้', 'error');
      }
    }
  }
};
</script>

<style scoped>
.text-purple {
  color: #6f42c1 !important;
}
</style>

