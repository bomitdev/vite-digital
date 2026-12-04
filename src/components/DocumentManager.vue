<template>
  <div class="document-manager">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
      <h2 class="section-title mb-0">
        <i class="bi bi-folder2-open me-2"></i> {{ title || formatCategory(category) }}
        <span v-if="files.length > 0" class="badge bg-primary-subtle text-primary rounded-pill fs-6 ms-2 px-2 py-1">
          {{ files.length }} รายการ
        </span>
      </h2>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <div v-if="files.length > 0" class="input-group input-group-sm" style="width: 220px;">
          <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
          <input
            type="text"
            class="form-control"
            v-model="searchQuery"
            placeholder="ค้นหาชื่อเอกสาร..."
          />
          <button
            v-if="searchQuery"
            type="button"
            class="btn btn-outline-secondary"
            @click="searchQuery = ''"
          >
            <i class="bi bi-x"></i>
          </button>
        </div>
        <div v-if="files.length > 0" class="btn-group btn-group-sm" role="group" aria-label="View mode">
          <button
            type="button"
            class="btn"
            :class="viewMode === 'list' ? 'btn-primary' : 'btn-outline-secondary bg-white'"
            @click="viewMode = 'list'"
            title="มุมมองรายการ"
          >
            <i class="bi bi-list-ul"></i>
          </button>
          <button
            type="button"
            class="btn"
            :class="viewMode === 'grid' ? 'btn-primary' : 'btn-outline-secondary bg-white'"
            @click="viewMode = 'grid'"
            title="มุมมองการ์ด"
          >
            <i class="bi bi-grid-fill"></i>
          </button>
        </div>
        <button v-if="isEditable" class="btn btn-primary btn-upload" @click="showUploadModal">
          <i class="bi bi-cloud-upload me-2"></i> อัปโหลดเอกสาร
        </button>
      </div>
    </div>

    <div v-if="loading" class="text-center py-5">
      <div class="spinner-border text-primary" role="status">
        <span class="visually-hidden">Loading...</span>
      </div>
    </div>

    <div v-else-if="filteredFiles.length === 0" class="text-center py-5 empty-state">
      <i class="bi bi-inbox fs-1 text-muted"></i>
      <p class="text-muted mt-2">
        {{ searchQuery ? `ไม่พบเอกสารที่ตรงกับ "${searchQuery}"` : 'ไม่พบเอกสารในหมวดนี้' }}
      </p>
    </div>

    <!-- List View (Default) -->
    <div v-else-if="viewMode === 'list'" class="card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th class="ps-4 text-center" style="width: 60px;">#</th>
              <th>ชื่อเอกสาร</th>
              <th class="text-nowrap" style="width: 170px;">วันที่อัปโหลด</th>
              <th class="text-end pe-4 text-nowrap" style="width: 180px;">จัดการ</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="(file, idx) in filteredFiles"
              :key="'list-' + file.id"
              class="cursor-pointer"
              @click="openFile(file)"
            >
              <td class="ps-4 text-center text-muted small fw-semibold">{{ idx + 1 }}</td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <i
                    class="bi fs-4 flex-shrink-0"
                    :class="isImage(file.file_name) ? 'bi-file-earmark-image-fill text-primary' : 'bi-file-earmark-pdf-fill text-danger'"
                  ></i>
                  <div>
                    <div class="fw-semibold text-dark">{{ file.file_name }}</div>
                    <span
                      v-if="!isImage(file.file_name) && pdfPageCounts[file.id]"
                      class="badge bg-secondary-subtle text-secondary rounded-pill"
                      style="font-size: 0.7rem;"
                    >
                      {{ pdfPageCounts[file.id] }} หน้า
                    </span>
                  </div>
                </div>
              </td>
              <td class="small text-muted text-nowrap">
                <i class="bi bi-calendar-event me-1"></i>{{ formatDate(file.uploaded_at) }}
              </td>
              <td class="text-end pe-4 text-nowrap" @click.stop>
                <div class="d-inline-flex gap-1">
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-primary rounded-pill px-3"
                    @click="openFile(file)"
                    title="เปิดดูเอกสาร"
                  >
                    <i class="bi bi-eye me-1"></i>เปิดดู
                  </button>
                  <button
                    v-if="isEditable"
                    type="button"
                    class="btn btn-sm btn-outline-warning text-dark rounded-pill px-2"
                    @click="renameFile(file)"
                    title="แก้ไขชื่อเอกสาร"
                  >
                    <i class="bi bi-pencil-square"></i>
                  </button>
                  <button
                    v-if="isEditable"
                    type="button"
                    class="btn btn-sm btn-outline-danger rounded-pill px-2"
                    @click="confirmDelete(file)"
                    title="ลบเอกสาร"
                  >
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Grid View -->
    <div v-else class="row g-3">
      <div v-for="file in filteredFiles" :key="file.id" class="col-6 col-md-4 col-lg-3">
        <div class="card h-100 document-card shadow-sm overflow-hidden" @click="openFile(file)">
          <div class="pdf-cover-box bg-light d-flex align-items-center justify-content-center position-relative border-bottom">
            <img
              v-if="isImage(file.file_name)"
              :src="getFileUrl(file)"
              class="pdf-cover-img"
              alt="thumbnail"
            />
            <img
              v-else-if="pdfCovers[file.id]"
              :src="pdfCovers[file.id]"
              class="pdf-cover-img"
              alt="PDF cover"
            />
            <div v-else class="text-center p-3">
              <i class="bi bi-file-earmark-pdf-fill text-danger" style="font-size: 3rem"></i>
            </div>

            <span
              v-if="!isImage(file.file_name) && pdfPageCounts[file.id]"
              class="badge bg-dark bg-opacity-75 position-absolute bottom-0 end-0 m-2"
            >
              {{ pdfPageCounts[file.id] }} หน้า
            </span>

            <button
              v-if="isEditable"
              type="button"
              class="btn btn-sm btn-danger position-absolute top-0 end-0 m-2 shadow-sm"
              @click.stop="confirmDelete(file)"
              title="ลบเอกสาร"
            >
              <i class="bi bi-trash"></i>
            </button>
          </div>
          <div class="card-body p-2 px-3">
            <h6 class="card-title text-truncate mb-1 small fw-bold" :title="file.file_name">
              {{ file.file_name }}
            </h6>
            <small class="text-muted" style="font-size: 0.75rem">
              <i class="bi bi-calendar-event me-1"></i>
              {{ formatDate(file.uploaded_at) }}
            </small>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal แสดงหน้า PDF แบบตารางภาพย่อ -->
    <div
      v-if="previewFile"
      class="modal fade show d-block"
      tabindex="-1"
      style="background-color: rgba(0, 0, 0, 0.6); z-index: 1055"
      @click.self="closePreviewModal"
    >
      <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header bg-light border-bottom">
            <div class="d-flex align-items-center gap-2 text-truncate">
              <i class="bi bi-file-earmark-pdf-fill text-danger fs-4"></i>
              <h5 class="modal-title fw-bold text-truncate mb-0">{{ previewFile.file_name }}</h5>
              <span v-if="previewTotalPages" class="badge bg-secondary ms-1">
                {{ previewTotalPages }} หน้า
              </span>
            </div>
            <div class="d-flex align-items-center gap-2">
              <button
                type="button"
                class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold"
                @click="openRawPdf(previewFile)"
              >
                <i class="bi bi-box-arrow-up-right me-1"></i> เปิดไฟล์เต็ม / ดาวน์โหลด
              </button>
              <button type="button" class="btn-close" @click="closePreviewModal"></button>
            </div>
          </div>

          <div class="modal-body p-4" style="background-color: #efefef">
            <div v-if="previewLoading && previewPages.length === 0" class="text-center py-5 text-muted">
              <div class="spinner-border text-primary me-2"></div> กำลังโหลดหน้าเอกสาร PDF...
            </div>

            <div v-else-if="previewZoomPage" class="text-center">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <button
                  type="button"
                  class="btn btn-sm btn-outline-dark rounded-pill px-3"
                  @click="previewZoomPage = null"
                >
                  <i class="bi bi-grid-3x3-gap me-1"></i> กลับไปมุมมองทุกหน้า
                </button>
                <span class="fw-bold">หน้า {{ previewZoomPage.pageNum }} / {{ previewTotalPages }}</span>
                <div class="btn-group btn-group-sm">
                  <button
                    type="button"
                    class="btn btn-outline-dark"
                    :disabled="previewZoomPage.pageNum <= 1"
                    @click="selectZoomPage(previewZoomPage.pageNum - 1)"
                  >
                    <i class="bi bi-chevron-left"></i>
                  </button>
                  <button
                    type="button"
                    class="btn btn-outline-dark"
                    :disabled="previewZoomPage.pageNum >= previewTotalPages"
                    @click="selectZoomPage(previewZoomPage.pageNum + 1)"
                  >
                    <i class="bi bi-chevron-right"></i>
                  </button>
                </div>
              </div>
              <img
                :src="previewZoomPage.dataUrl"
                class="img-fluid shadow bg-white p-2 border"
                style="max-height: 75vh"
                alt="Zoomed page"
              />
            </div>

            <div v-else class="row g-4">
              <div
                v-for="p in previewPages"
                :key="'page-' + p.pageNum"
                class="col-6 col-sm-4 col-md-3 text-center"
              >
                <div
                  class="pdf-grid-thumb bg-white p-1 shadow-sm border mx-auto"
                  @click="previewZoomPage = p"
                  title="คลิกเพื่อขยายดูหน้านี้"
                >
                  <img :src="p.dataUrl" class="img-fluid d-block mx-auto" :alt="'Page ' + p.pageNum" />
                </div>
                <div class="small fw-semibold text-secondary mt-2">{{ p.pageNum }}</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Upload Modal (Simulated with SweetAlert or custom modal) -->
    <!-- Using Hidden File Input for Simplicity -->
    <input
      type="file"
      ref="fileInput"
      class="d-none"
      accept="application/pdf,image/png,image/jpeg,image/jpg"
      @change="handleFileSelect"
    />
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import axios from 'axios';
import Swal from 'sweetalert2';
import * as pdfjsLib from 'pdfjs-dist';

pdfjsLib.GlobalWorkerOptions.workerSrc = `${import.meta.env.BASE_URL}pdf.worker.min.mjs`;

const props = defineProps({
  category: {
    type: String,
    required: true
  },
  title: {
    type: String,
    default: ''
  },
  isEditable: {
    type: Boolean,
    default: false
  }
});

const files = ref([]);
const viewMode = ref('list');
const searchQuery = ref('');
const filteredFiles = computed(() => {
  const q = String(searchQuery.value || '').trim().toLowerCase();
  if (!q) return files.value;
  return files.value.filter((f) => String(f.file_name || '').toLowerCase().includes(q));
});
const loading = ref(false);
const fileInput = ref(null);
const pdfCovers = ref({});
const pdfPageCounts = ref({});
const previewFile = ref(null);
const previewPages = ref([]);
const previewTotalPages = ref(0);
const previewLoading = ref(false);
const previewZoomPage = ref(null);

const formatCategory = (cat) => {
  return cat.charAt(0).toUpperCase() + cat.slice(1);
};

const isImage = (filename) => {
  if (!filename) return false;
  const ext = filename.split('.').pop().toLowerCase();
  return ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext);
};

const formatDate = (dateString) => {
  if (!dateString) return '';
  const date = new Date(dateString);
  return date.toLocaleDateString('th-TH', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  });
};

const fetchFiles = async () => {
  loading.value = true;
  try {
    const response = await axios.get(
      `/backend/api-digital/document_center/get_files_pdf.php?category=${props.category}`
    );
    files.value = response.data;
    renderPdfCovers(response.data);
  } catch (error) {
    console.error('Error fetching files:', error);
    Swal.fire({
      icon: 'error',
      title: 'ข้อผิดพลาด',
      text: 'ไม่สามารถโหลดข้อมูลเอกสารได้'
    });
  } finally {
    loading.value = false;
  }
};

const showUploadModal = () => {
  fileInput.value.click();
};

const handleFileSelect = async (event) => {
  const file = event.target.files[0];
  if (!file) return;

  // Reset input
  event.target.value = '';

  // Confirm upload with name input
  const { value: customName, isConfirmed } = await Swal.fire({
    title: 'ระบุชื่อเอกสาร',
    html: `
      <div class="mb-3">
        <label class="form-label text-start w-100">ชื่อเอกสาร</label>
        <input id="swal-input1" class="form-control" placeholder="${file.name}">
      </div>
      <div class="text-muted small text-start">หากไม่ระบุจะใช้ชื่อไฟล์: ${file.name}</div>
    `,
    focusConfirm: false,
    showCancelButton: true,
    confirmButtonText: 'ยืนยันและอัปโหลด',
    cancelButtonText: 'ยกเลิก',
    confirmButtonColor: '#198754',
    preConfirm: () => {
      return document.getElementById('swal-input1').value;
    }
  });

  if (isConfirmed) {
    uploadFile(file, customName);
  }
};

const uploadFile = async (file, customName) => {
  const formData = new FormData();
  formData.append('pdf_file', file);
  formData.append('category', props.category);
  formData.append('custom_name', customName);

  Swal.fire({
    title: 'กำลังอัปโหลด...',
    didOpen: () => {
      Swal.showLoading();
    },
    allowOutsideClick: false
  });

  try {
    const response = await axios.post(
      '/backend/api-digital/document_center/upload_pdf.php',
      formData,
      {
        headers: {
          'Content-Type': 'multipart/form-data'
        }
      }
    );

    if (response.data.success) {
      Swal.fire({
        icon: 'success',
        title: 'สำเร็จ',
        text: 'อัปโหลดเอกสารเรียบร้อยแล้ว',
        timer: 1500,
        showConfirmButton: false
      });
      fetchFiles();
    } else {
      throw new Error(response.data.error || 'Upload failed');
    }
  } catch (error) {
    console.error('Upload error:', error);
    Swal.fire({
      icon: 'error',
      title: 'เกิดข้อผิดพลาด',
      text: error.message || 'ไม่สามารถอัปโหลดไฟล์ได้'
    });
  }
};

const confirmDelete = async (file) => {
  const result = await Swal.fire({
    title: 'ยืนยันการลบ',
    text: `ต้องการลบไฟล์ "${file.file_name}" หรือไม่?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#d33',
    cancelButtonColor: '#3085d6',
    confirmButtonText: 'ใช่, ลบเลย',
    cancelButtonText: 'ยกเลิก'
  });

  if (result.isConfirmed) {
    deleteFile(file);
  }
};

const deleteFile = async (file) => {
  Swal.fire({
    title: 'กำลังลบ...',
    didOpen: () => {
      Swal.showLoading();
    },
    allowOutsideClick: false
  });

  try {
    const response = await axios.post('/backend/api-digital/document_center/delete_pdf.php', {
      id: file.id,
      file_path: file.file_path
    });

    if (response.data.success) {
      Swal.fire({
        icon: 'success',
        title: 'ลบสำเร็จ',
        timer: 1500,
        showConfirmButton: false
      });
      fetchFiles();
    } else {
      throw new Error(response.data.error || 'ลบไม่สำเร็จ');
    }
  } catch (error) {
    console.error('Delete error:', error);
    Swal.fire({
      icon: 'error',
      title: 'เกิดข้อผิดพลาด',
      text: 'ไม่สามารถลบไฟล์ได้'
    });
  }
};

const renameFile = async (file) => {
  const { value: newName } = await Swal.fire({
    title: 'แก้ไขชื่อเอกสาร',
    input: 'text',
    inputLabel: 'ชื่อเอกสารที่แสดง',
    inputValue: file.file_name,
    showCancelButton: true,
    confirmButtonText: 'บันทึก',
    cancelButtonText: 'ยกเลิก',
    reverseButtons: true,
    inputValidator: (val) => {
      if (!val || !val.trim()) {
        return 'กรุณาระบุชื่อเอกสาร';
      }
    }
  });

  if (newName && newName.trim() !== file.file_name) {
    try {
      const res = await axios.post('/backend/api-digital/document_center/update_file_name.php', {
        id: file.id,
        file_name: newName.trim()
      });
      if (res.data?.status === 'success') {
        file.file_name = newName.trim();
        Swal.fire({
          icon: 'success',
          title: 'แก้ไขชื่อเรียบร้อยแล้ว',
          timer: 1300,
          showConfirmButton: false
        });
      } else {
        Swal.fire('เกิดข้อผิดพลาด', res.data?.message || 'ไม่สามารถแก้ไขชื่อได้', 'error');
      }
    } catch (error) {
      Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
    }
  }
};

const getFileUrl = (file) => {
  return `/backend/api-digital/uploads/${encodeURIComponent(file.file_path)}`;
};

const renderPageToDataUrl = async (pdf, pageNum, scale = 0.6) => {
  const page = await pdf.getPage(pageNum);
  const viewport = page.getViewport({ scale });
  const canvas = document.createElement('canvas');
  canvas.width = viewport.width;
  canvas.height = viewport.height;
  const ctx = canvas.getContext('2d');
  await page.render({ canvasContext: ctx, viewport }).promise;
  return canvas.toDataURL('image/jpeg', 0.85);
};

const renderPdfCovers = async (fileList) => {
  for (const file of fileList || []) {
    if (isImage(file.file_name) || pdfCovers.value[file.id]) continue;
    try {
      const pdf = await pdfjsLib.getDocument(getFileUrl(file)).promise;
      pdfPageCounts.value = { ...pdfPageCounts.value, [file.id]: pdf.numPages };
      const dataUrl = await renderPageToDataUrl(pdf, 1, 0.55);
      pdfCovers.value = { ...pdfCovers.value, [file.id]: dataUrl };
    } catch (e) {
      console.warn('PDF cover render skipped for', file.file_name, e);
    }
  }
};

const openRawPdf = (file) => {
  window.open(getFileUrl(file), '_blank');
};

const closePreviewModal = () => {
  previewFile.value = null;
  previewPages.value = [];
  previewTotalPages.value = 0;
  previewZoomPage.value = null;
};

const selectZoomPage = (pageNum) => {
  const found = previewPages.value.find((p) => p.pageNum === pageNum);
  if (found) previewZoomPage.value = found;
};

const openFile = async (file) => {
  if (isImage(file.file_name)) {
    window.open(getFileUrl(file), '_blank');
    return;
  }
  previewFile.value = file;
  previewPages.value = [];
  previewTotalPages.value = 0;
  previewZoomPage.value = null;
  previewLoading.value = true;
  try {
    const pdf = await pdfjsLib.getDocument(getFileUrl(file)).promise;
    previewTotalPages.value = pdf.numPages;
    for (let i = 1; i <= pdf.numPages; i++) {
      if (!previewFile.value || previewFile.value.id !== file.id) break;
      const dataUrl = await renderPageToDataUrl(pdf, i, 0.9);
      previewPages.value.push({ pageNum: i, dataUrl });
    }
  } catch (err) {
    console.error('Error rendering PDF pages:', err);
    closePreviewModal();
    window.open(getFileUrl(file), '_blank');
  } finally {
    previewLoading.value = false;
  }
};

watch(
  () => props.category,
  () => {
    fetchFiles();
  }
);

onMounted(() => {
  fetchFiles();
});
</script>

<style scoped>
.document-manager {
  background-color: #fff;
  padding: 20px;
  border-radius: 15px;
  /* box-shadow: 0 4px 6px rgba(0,0,0,0.05); */
}

.section-title {
  color: #6f42c1;
  font-weight: 700;
}

.btn-upload {
  background: linear-gradient(to right, #6f42c1, #59359a);
  border: none;
  font-weight: 600;
  transition: all 0.2s;
}

.btn-upload:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(111, 66, 193, 0.3);
}

.document-card {
  transition: all 0.2s;
  border: 1px solid #eee;
  cursor: pointer;
}

.document-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1) !important;
  border-color: #6f42c1;
}

.file-icon {
  flex-shrink: 0;
  width: 50px;
  height: 50px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.file-thumbnail {
  width: 50px;
  height: 50px;
  object-fit: cover;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.empty-state {
  background-color: #f8f9fa;
  border-radius: 10px;
  border: 2px dashed #dee2e6;
}

.pdf-cover-box {
  height: 220px;
  background-color: #f1f3f5;
  overflow: hidden;
  padding: 10px;
}

.pdf-cover-img {
  max-height: 100%;
  max-width: 100%;
  object-fit: contain;
  background: #fff;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
}

.pdf-grid-thumb {
  cursor: pointer;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
  max-width: 190px;
}

.pdf-grid-thumb:hover {
  transform: translateY(-3px);
  box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15) !important;
}
</style>
