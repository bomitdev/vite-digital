<template>
  <div class="container-fluid py-4 min-vh-100" style="background-color: #f8f9fa">
    <div class="row justify-content-center">
      <div class="col-12 col-lg-10">
        <!-- Header Section -->
        <div class="d-flex align-items-center justify-content-between mb-4">
          <div>
            <h4 class="fw-bold mb-1 text-dark">
              <i class="bi bi-github me-2 text-primary"></i>Git Synchronization
            </h4>
            <p class="text-muted mb-0">ระบบจัดการอัพโหลดและดาวน์โหลดข้อมูลผ่าน GitHub</p>
          </div>
          <button class="btn btn-outline-secondary rounded-pill px-4" @click="$router.push('/home-backoffice')">
            <i class="bi bi-house-door me-2"></i>กลับหน้าหลัก
          </button>
        </div>

        <div class="row g-4 justify-content-center">
          <!-- Push Card -->
          <div class="col-md-8">
            <div class="card border-0 shadow-sm rounded-4">
              <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                  <div class="bg-primary bg-opacity-10 p-3 rounded-circle me-3">
                    <i class="bi bi-cloud-arrow-up text-primary fs-4"></i>
                  </div>
                  <div>
                    <h5 class="fw-bold mb-0">อัพโหลดขึ้นระบบ (Push)</h5>
                    <small class="text-muted">ส่งไฟล์จากเครื่องเซิร์ฟเวอร์ไปยัง GitHub</small>
                  </div>
                </div>
                
                <div class="d-flex align-items-center justify-content-between mb-3">
                  <p class="mb-0 text-secondary fw-semibold">เลือกกลุ่มไฟล์ที่ต้องการบันทึกการเปลี่ยนแปลงและอัพโหลด:</p>
                  <button class="btn btn-sm btn-outline-primary rounded-pill px-3" @click="toggleSelectAll">
                    <i class="bi" :class="isAllSelected ? 'bi-dash-circle' : 'bi-check-all'"></i>
                    {{ isAllSelected ? 'ยกเลิกการเลือกทั้งหมด' : 'เลือกทั้งหมด' }}
                  </button>
                </div>
                
                <div class="border rounded-4 p-3 mb-4 bg-light shadow-xs">
                  <div class="row g-2">
                    <div class="col-12" v-for="group in availableGroups" :key="group.id">
                      <div class="form-check p-2 rounded-3 bg-white border d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center flex-grow-1">
                          <input
                            class="form-check-input ms-1 me-2"
                            type="checkbox"
                            :value="group.id"
                            :id="'group-' + group.id"
                            v-model="selectedGroupIds"
                          />
                          <label class="form-check-label ms-1 cursor-pointer flex-grow-1 mb-0" :for="'group-' + group.id">
                            <i class="bi me-2 text-primary" :class="group.icon || 'bi-folder-fill'"></i>
                            <strong>{{ group.name }}</strong>
                            <div class="text-muted small ps-4 mt-1">{{ group.desc }}</div>
                          </label>
                        </div>
                        <span class="badge bg-light text-secondary border rounded-pill px-3 py-1 me-2 d-none d-md-inline-block small">
                          {{ group.badge }}
                        </span>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="row g-3">
                  <div class="col-sm-4">
                    <button 
                      class="btn btn-primary w-100 rounded-pill py-2 fw-bold shadow-sm" 
                      @click="confirmAction('push')"
                      :disabled="loading || selectedPaths.length === 0"
                    >
                      <span v-if="loadingAction === 'push'" class="spinner-border spinner-border-sm me-2"></span>
                      <i v-else class="bi bi-upload me-2"></i> อัพโหลด (Push)
                    </button>
                  </div>
                  <div class="col-sm-5">
                    <button 
                      class="btn btn-danger w-100 rounded-pill py-2 fw-bold shadow-sm" 
                      @click="confirmAction('pull')"
                      :disabled="loading || selectedPaths.length === 0"
                    >
                      <span v-if="loadingAction === 'pull'" class="spinner-border spinner-border-sm me-2"></span>
                      <i v-else class="bi bi-download me-2"></i> โหลดกลับมาทับ (Pull)
                    </button>
                  </div>
                  <div class="col-sm-3">
                    <button 
                      class="btn btn-outline-secondary w-100 rounded-pill py-2 fw-bold" 
                      @click="performAction('status')"
                      :disabled="loading"
                    >
                      <span v-if="loadingAction === 'status'" class="spinner-border spinner-border-sm me-2"></span>
                      <i v-else class="bi bi-info-circle me-2"></i> สถานะ
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Output Console -->
          <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
              <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold"><i class="bi bi-terminal me-2"></i>Terminal Output</h6>
                <button class="btn btn-sm btn-outline-light" @click="logs = ''" v-if="logs">Clear</button>
              </div>
              <div class="card-body bg-dark p-0">
                <div class="console-output p-4 font-monospace text-light" style="min-height: 250px; max-height: 500px; overflow-y: auto;">
                  <div v-if="!logs" class="text-secondary text-center my-5">
                    <i class="bi bi-activity fs-1 d-block mb-3"></i>
                    No output to display. Run an action to see logs.
                  </div>
                  <pre v-else class="mb-0 text-light" style="white-space: pre-wrap; font-size: 0.9rem;">{{ logs }}</pre>
                </div>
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

export default {
  name: 'GitSync',
  data() {
    return {
      availableGroups: [
        {
          id: 'src',
          name: 'Frontend Source Code',
          badge: 'src/',
          icon: 'bi-filetype-vue',
          desc: 'หน้าเว็บทั้งหมด (รวมงานแจ้งซ่อมบำรุง), คอมโพเนนต์ และ Router',
          paths: ['src']
        },
        {
          id: 'backend',
          name: 'Backend API',
          badge: 'backend/',
          icon: 'bi-filetype-php',
          desc: 'API งานแจ้งซ่อมบำรุง, ตารางเวร, คลังพัสดุ (ไม่รวม .env และรูปภาพ uploads)',
          paths: ['backend']
        },
        {
          id: 'config',
          name: 'โครงสร้างหลัก, Docs & Assets',
          badge: 'root, docs/ & public/',
          icon: 'bi-gear-fill',
          desc: 'index.html, package.json, package-lock.json, vite.config.js, .gitignore, README.md, docs/ และ public/',
          paths: ['index.html', 'package.json', 'package-lock.json', 'vite.config.js', '.gitignore', 'README.md', 'docs', 'public']
        },
        {
          id: 'cron',
          name: 'สคริปต์อัตโนมัติ (MOPH Notify & Audit Log Cron)',
          badge: 'cron scripts',
          icon: 'bi-bell-fill',
          desc: 'cron_daily_repair_notify.php, cron_daily_schedule_notify.php, cron_daily_dept_schedule_notify.php, cron_audit_log_retention.php, run-daily-notify.bat/vbs',
          paths: [
            'cron_daily_repair_notify.php',
            'cron_daily_schedule_notify.php',
            'cron_daily_dept_schedule_notify.php',
            'cron_audit_log_retention.php',
            'run-daily-notify.bat',
            'run-daily-notify.vbs'
          ]
        },
        {
          id: 'tray',
          name: 'สคริปต์ System Tray & Auto-Start',
          badge: 'system tray',
          icon: 'bi-windows',
          desc: 'start-all.bat, tray-runner.ps1, run-tray.vbs, stop-tray.bat, disable-autostart.bat',
          paths: [
            'start-all.bat',
            'tray-runner.ps1',
            'run-tray.vbs',
            'stop-tray.bat',
            'disable-autostart.bat',
            'electron'
          ]
        }
      ],
      selectedGroupIds: ['src', 'backend', 'config', 'cron', 'tray'], // Default select all
      loading: false,
      loadingAction: null,
      logs: ''
    };
  },
  computed: {
    selectedPaths() {
      const paths = [];
      this.selectedGroupIds.forEach(id => {
        const group = this.availableGroups.find(g => g.id === id);
        if (group && group.paths) {
          paths.push(...group.paths);
        }
      });
      return [...new Set(paths)];
    },
    isAllSelected() {
      return this.selectedGroupIds.length === this.availableGroups.length;
    }
  },
  methods: {
    toggleSelectAll() {
      if (this.isAllSelected) {
        this.selectedGroupIds = [];
      } else {
        this.selectedGroupIds = this.availableGroups.map(g => g.id);
      }
    },
    async confirmAction(action) {
      if (action !== 'push' && action !== 'pull') return;
      
      let title, text, icon, confirmButtonText, confirmButtonColor;

      if (action === 'push') {
        title = 'ยืนยันการอัพโหลด?';
        text = `คุณกำลังจะอัพโหลดไฟล์ (${this.selectedPaths.length} รายการ/โฟลเดอร์) ไปยัง GitHub`;
        icon = 'question';
        confirmButtonText = 'อัพโหลด';
        confirmButtonColor = '#0d6efd';
      } else {
        title = 'ยืนยันโหลดทับข้อมูล?';
        text = 'คำเตือน: ข้อมูลในเครื่องของคุณที่ยังไม่ได้อัพโหลดจะถูกลบทิ้ง และแทนที่ด้วยข้อมูลล่าสุดจาก GitHub ยืนยันหรือไม่?';
        icon = 'warning';
        confirmButtonText = 'โหลดทับเดี๋ยวนี้';
        confirmButtonColor = '#dc3545';
      }

      const result = await Swal.fire({
        title, text, icon,
        showCancelButton: true,
        confirmButtonColor,
        cancelButtonColor: '#6c757d',
        confirmButtonText,
        cancelButtonText: 'ยกเลิก'
      });

      if (result.isConfirmed) {
        this.performAction(action);
      }
    },
    
    async performAction(action) {
      this.loading = true;
      this.loadingAction = action;
      
      try {
        const payload = { action };
        if (action === 'push' || action === 'pull') {
          payload.folders = this.selectedPaths;
        }

        const res = await axios.post('/backend/git_sync.php', payload, { timeout: 60000 });
        
        if (res.data.status === 'success') {
          this.logs = res.data.logs + "\n\n" + this.logs; // Append new logs to top
          if (res.data.needs_npm_install) {
            Swal.fire({
              icon: 'warning',
              title: 'ดึงโค้ดสำเร็จ (มีแพ็กเกจใหม่)',
              text: 'ไฟล์ package.json มีการเปลี่ยนแปลง กรุณารัน npm install บนเครื่องนี้เพิ่มเติมหากบางหน้าเปิดไม่ได้'
            });
          } else {
            Swal.fire({
              icon: 'success',
              title: 'ดำเนินการเสร็จสิ้น',
              text: 'กรุณาตรวจสอบผลลัพธ์ในกล่องข้อความด้านล่าง',
              timer: 2000,
              showConfirmButton: false
            });
          }
        } else {
          if (res.data.logs) {
            this.logs = res.data.logs + "\n\n" + this.logs;
          }
          Swal.fire('เกิดข้อผิดพลาด', res.data.message || 'Unknown error', 'error');
        }
      } catch (err) {
        console.error(err);
        Swal.fire('ข้อผิดพลาดการเชื่อมต่อ', 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้', 'error');
      } finally {
        this.loading = false;
        this.loadingAction = null;
      }
    }
  }
};
</script>

<style scoped>
.cursor-pointer {
  cursor: pointer;
}
.console-output {
  background-color: #1e1e1e;
  border-radius: 0 0 1rem 1rem;
}
pre {
  color: #a9b7c6; /* IDE-like text color */
}
</style>
