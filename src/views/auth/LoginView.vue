<template>
  <div class="login-page d-flex align-items-center justify-content-center p-3 p-md-4">
    <!-- Main Cloud-Wave Login Card -->
    <div class="login-card position-relative overflow-hidden">
      <!-- Subtle glowing highlight on purple top-right -->
      <div class="card-glow-spot" aria-hidden="true"></div>

      <!-- Crisp White Cloud Layer (Desktop) -->
      <svg
        class="card-cloud-svg d-none d-lg-block"
        viewBox="0 0 1000 580"
        preserveAspectRatio="none"
        aria-hidden="true"
      >
        <defs>
          <filter id="cloudShadow" x="-10%" y="-10%" width="125%" height="130%">
            <feDropShadow
              dx="0"
              dy="8"
              stdDeviation="9"
              flood-color="#1d0054"
              flood-opacity="0.28"
            />
          </filter>
        </defs>
        <path
          filter="url(#cloudShadow)"
          fill="#ffffff"
          d="M 0,0
             L 375,0
             C 402,0 424,18 434,42
             C 456,30 486,36 503,58
             C 540,40 595,54 620,96
             C 656,90 698,104 724,132
             C 764,120 812,132 840,162
             C 892,146 948,124 1000,92
             L 1000,452
             C 974,458 952,448 938,434
             C 910,474 850,486 802,462
             C 760,496 688,500 638,472
             C 598,500 544,502 506,478
             C 476,506 434,514 400,498
             C 365,542 302,568 242,580
             L 0,580
             Z"
        />
      </svg>

      <!-- Hidden SVG Filter for Smooth Round White Sticker Outline + Drop Shadow -->
      <svg width="0" height="0" class="position-absolute" aria-hidden="true">
        <defs>
          <filter id="logoStickerOutline" x="-25%" y="-25%" width="150%" height="150%">
            <feGaussianBlur in="SourceAlpha" stdDeviation="3.2" result="blurredAlpha" />
            <feComponentTransfer in="blurredAlpha" result="roundDilated">
              <feFuncA type="linear" slope="14" intercept="-0.4" />
            </feComponentTransfer>
            <feFlood flood-color="#ffffff" flood-opacity="1" result="whiteFill" />
            <feComposite in="whiteFill" in2="roundDilated" operator="in" result="whiteOutline" />
            <feDropShadow
              in="whiteOutline"
              dx="0"
              dy="4"
              stdDeviation="6"
              flood-color="#140036"
              flood-opacity="0.32"
              result="outlinedShadow"
            />
            <feMerge>
              <feMergeNode in="outlinedShadow" />
              <feMergeNode in="SourceGraphic" />
            </feMerge>
          </filter>
        </defs>
      </svg>

      <!-- Mobile White Background Layer -->
      <div class="card-mobile-bg d-lg-none" aria-hidden="true"></div>

      <!-- Content Grid -->
      <div class="row g-0 position-relative card-content-row align-items-center">
        <!-- Left Column: Sign In Form -->
        <div class="col-lg-6 px-4 px-sm-5 py-4 py-lg-5">
          <div class="form-panel mx-auto">
            <!-- Mobile Logo -->
            <div class="text-center d-lg-none mb-2">
              <img :src="cnmhLogo" alt="Chanuman Hospital Logo" class="mobile-logo" />
            </div>

            <div class="text-center mb-4">
              <h2 class="hello-title mb-2">Eoffice</h2>
              <p class="hello-subtitle mb-0">
                เข้าสู่ระบบด้วยชื่อผู้ใช้และรหัสผ่าน <strong>HOSOffice</strong>
              </p>
            </div>

            <form @submit.prevent="handleLogin" novalidate>
              <!-- Username Pill -->
              <div class="pill-input-wrap mb-3">
                <span class="pill-icon-badge" aria-hidden="true">
                  <i class="bi bi-person-fill"></i>
                </span>
                <input
                  v-model="form.username"
                  type="text"
                  class="pill-input"
                  placeholder="ชื่อผู้ใช้งาน (Username)"
                  autocomplete="username"
                  required
                />
              </div>

              <!-- Password Pill -->
              <div class="pill-input-wrap mb-2">
                <span class="pill-icon-badge" aria-hidden="true">
                  <i class="bi bi-shield-lock-fill"></i>
                </span>
                <input
                  v-model="form.password"
                  :type="showPassword ? 'text' : 'password'"
                  class="pill-input pe-2"
                  placeholder="รหัสผ่าน (Password)"
                  autocomplete="current-password"
                  required
                />
                <button
                  type="button"
                  class="btn-eye-toggle"
                  @click="showPassword = !showPassword"
                  :aria-label="showPassword ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน'"
                  tabindex="-1"
                >
                  <i class="bi" :class="showPassword ? 'bi-eye-slash' : 'bi-eye'"></i>
                </button>
              </div>

              <!-- Remember Me & Forgot Password -->
              <div class="d-flex justify-content-between align-items-center px-2 mb-3 options-row">
                <label class="remember-check d-inline-flex align-items-center gap-2 cursor-pointer">
                  <input
                    v-model="rememberMe"
                    type="checkbox"
                    class="form-check-input remember-checkbox mt-0"
                  />
                  <span>จดจำชื่อผู้ใช้</span>
                </label>
                <a
                  href="#"
                  class="forgot-link text-decoration-none"
                  @click.prevent="handleForgotPassword"
                >
                  ลืมรหัสผ่าน?
                </a>
              </div>

              <!-- Error Alert -->
              <transition name="fade">
                <div v-if="errorMessage" class="error-box mb-3">
                  <i class="bi bi-exclamation-circle-fill me-2"></i>
                  <span>{{ errorMessage }}</span>
                </div>
              </transition>

              <!-- Primary Sign In Pill Button -->
              <div class="text-center mb-3">
                <button type="submit" class="btn-signin-pill" :disabled="loading">
                  <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>
                  {{ loading ? 'กำลังตรวจสอบ...' : 'ลงชื่อเข้าใช้' }}
                </button>
              </div>

              <!-- Divider -->
              <div class="divider-line my-3">
                <span>หรือเข้าใช้งานด้วย</span>
              </div>

              <!-- Provider ID Pill Button -->
              <a
                :href="`${backendUrl}/vue-app/vite-digital/login-providerid/index.php`"
                class="btn-provider-pill w-100 py-2 px-3 fw-semibold mb-3 d-flex align-items-center justify-content-center text-decoration-none"
              >
                <img
                  :src="`${backendUrl}/vue-app/vite-digital/login-providerid/assets/img/provider_logo.png`"
                  alt="Provider ID Logo"
                  class="provider-logo me-2"
                />
                <span>เข้าสู่ระบบด้วย Provider ID</span>
              </a>

              <!-- Back to Home -->
              <div class="text-center">
                <router-link to="/" class="back-link">
                  <i class="bi bi-arrow-left me-1"></i>กลับสู่หน้าหลัก
                </router-link>
              </div>
            </form>
          </div>
        </div>

        <!-- Right Column: Welcome Back Panel (logo floats over top-right purple cloud sky) -->
        <div class="col-lg-6 d-none d-lg-flex flex-column align-items-center justify-content-start px-4 pb-5 pt-2 text-center welcome-col">
          <div class="welcome-panel">
            <img :src="cnmhLogo" alt="โรงพยาบาลชานุมาน" class="welcome-logo" />
            <h2 class="welcome-title mb-2">Welcome Back!</h2>
            <p class="welcome-desc mb-0">
              ยินดีต้อนรับสู่ระบบสารสนเทศเพื่อการบริหารจัดการ <strong>(E-Office)</strong><br />
              โรงพยาบาลชานุมาน จังหวัดอำนาจเจริญ<br />
              เชื่อมโยงบริการดิจิทัล สะดวก รวดเร็ว และปลอดภัย
            </p>
          </div>
        </div>
      </div>
    </div>

    <!-- Custom Cloud-Wave Forgot Password Modal -->
    <transition name="modal-pop">
      <div
        v-if="showForgotModal"
        class="forgot-backdrop d-flex align-items-center justify-content-center p-3"
        @click.self="closeForgotModal"
      >
        <div class="forgot-modal-card position-relative overflow-hidden" role="dialog" aria-modal="true">
          <!-- Purple Sky Header with Cloud Wave Bottom -->
          <div class="forgot-header position-relative">
            <div class="forgot-header-glow" aria-hidden="true"></div>
            <button
              type="button"
              class="btn-forgot-close"
              @click="closeForgotModal"
              :disabled="forgotLoading"
              aria-label="ปิดหน้าต่าง"
            >
              <i class="bi bi-x-lg"></i>
            </button>

            <svg
              class="forgot-cloud-wave"
              viewBox="0 0 500 95"
              preserveAspectRatio="none"
              aria-hidden="true"
            >
              <path
                fill="#ffffff"
                d="M0,62 C38,36 88,38 122,64 C158,30 222,26 262,58 C302,28 368,30 404,62 C436,42 472,42 500,58 L500,95 L0,95 Z"
              />
            </svg>

            <!-- Floating Key Icon Badge -->
            <div class="forgot-floating-icon" :class="{ 'is-success': forgotSuccessMsg }">
              <i class="bi" :class="forgotSuccessMsg ? 'bi-check-lg' : 'bi-key-fill'"></i>
            </div>
          </div>

          <!-- Modal Body -->
          <div class="forgot-body px-4 pb-4 pt-2 text-center">
            <template v-if="!forgotSuccessMsg">
              <h4 class="forgot-title mb-1">ลืมรหัสผ่าน?</h4>
              <p class="forgot-subtitle mb-3">
                กรุณากรอกเลขประจำตัวประชาชน 13 หลัก<br />
                ระบบจะส่งข้อมูลเข้าสู่ระบบไปยัง <strong>หมอพร้อม / Line</strong> ของท่าน
              </p>

              <form @submit.prevent="submitForgotPassword" novalidate>
                <div
                  class="pill-input-wrap forgot-pill-wrap mb-2"
                  :class="{
                    'is-invalid-pill': forgotErrorMsg,
                    'is-complete-pill': forgotRawCid.length === 13 && !forgotErrorMsg
                  }"
                >
                  <span class="pill-icon-badge" aria-hidden="true">
                    <i class="bi bi-person-vcard-fill"></i>
                  </span>
                  <input
                    ref="forgotCidInputRef"
                    :value="formattedForgotCid"
                    @input="onForgotCidInput"
                    type="text"
                    inputmode="numeric"
                    maxlength="17"
                    class="pill-input forgot-cid-input"
                    placeholder="x-xxxx-xxxxx-xx-x"
                    :disabled="forgotLoading"
                    autocomplete="off"
                  />
                  <span
                    class="cid-count-badge"
                    :class="{ 'is-done': forgotRawCid.length === 13 }"
                  >
                    <i v-if="forgotRawCid.length === 13" class="bi bi-check-circle-fill me-1"></i>{{ forgotRawCid.length }}/13
                  </span>
                </div>

                <transition name="fade">
                  <div v-if="forgotErrorMsg" class="forgot-error-msg text-start mb-3">
                    <i class="bi bi-exclamation-circle-fill me-1"></i>
                    <span>{{ forgotErrorMsg }}</span>
                  </div>
                </transition>

                <div class="d-flex justify-content-center gap-2 mt-4">
                  <button
                    type="button"
                    class="btn-cancel-pill"
                    @click="closeForgotModal"
                    :disabled="forgotLoading"
                  >
                    ยกเลิก
                  </button>
                  <button
                    type="submit"
                    class="btn-signin-pill btn-forgot-submit"
                    :disabled="forgotLoading"
                  >
                    <span v-if="forgotLoading" class="spinner-border spinner-border-sm me-2"></span>
                    <i v-else class="bi bi-send-fill me-2"></i>
                    {{ forgotLoading ? 'กำลังส่งข้อมูล...' : 'ส่งข้อมูล' }}
                  </button>
                </div>
              </form>
            </template>

            <!-- Success State inside Modal -->
            <template v-else>
              <h4 class="forgot-title text-success mb-2">ส่งข้อมูลสำเร็จ!</h4>
              <p class="forgot-subtitle mb-4">
                {{ forgotSuccessMsg }}
              </p>
              <button type="button" class="btn-signin-pill" @click="closeForgotModal">
                ตกลง
              </button>
            </template>
          </div>
        </div>
      </div>
    </transition>

    <!-- Custom Cloud-Wave OTP / Google Authenticator Modal -->
    <transition name="modal-pop">
      <div
        v-if="showOtpModal"
        class="forgot-backdrop d-flex align-items-center justify-content-center p-3"
        @click.self="closeOtpModal"
      >
        <div class="forgot-modal-card otp-modal-card position-relative overflow-hidden" role="dialog" aria-modal="true">
          <!-- Purple Sky Header with Cloud Wave Bottom -->
          <div class="forgot-header position-relative">
            <div class="forgot-header-glow" aria-hidden="true"></div>
            <button
              type="button"
              class="btn-forgot-close"
              @click="closeOtpModal"
              :disabled="otpVerifying"
              aria-label="ปิดหน้าต่าง"
            >
              <i class="bi bi-x-lg"></i>
            </button>

            <svg
              class="forgot-cloud-wave"
              viewBox="0 0 500 95"
              preserveAspectRatio="none"
              aria-hidden="true"
            >
              <path
                fill="#ffffff"
                d="M0,62 C38,36 88,38 122,64 C158,30 222,26 262,58 C302,28 368,30 404,62 C436,42 472,42 500,58 L500,95 L0,95 Z"
              />
            </svg>

            <!-- Floating Shield / Authenticator Icon Badge -->
            <div class="forgot-floating-icon">
              <i class="bi" :class="otpIsTotp ? 'bi-shield-lock-fill' : 'bi-phone-vibrate-fill'"></i>
            </div>
          </div>

          <!-- Modal Body -->
          <div class="forgot-body px-4 pb-4 pt-2 text-center">
            <h4 class="forgot-title mb-1">
              {{ otpIsTotp ? 'ยืนยันรหัส Authenticator' : 'ยืนยันรหัส OTP' }}
            </h4>
            <p class="forgot-subtitle mb-3" v-if="otpIsTotp">
              กรุณาเปิดแอป <strong>Google Authenticator</strong><br />
              และกรอกรหัส 6 หลักเพื่อเข้าสู่ระบบ
            </p>
            <p class="forgot-subtitle mb-2" v-else>
              ส่งรหัส OTP ไปยังแอป <strong>หมอพร้อม</strong> เรียบร้อยแล้ว<br />
              กรุณากรอกรหัส 6 หลักเพื่อเข้าสู่ระบบ
            </p>

            <!-- Reference Code & Countdown Timer Badges for MOPH OTP -->
            <div v-if="!otpIsTotp" class="d-flex flex-wrap justify-content-center align-items-center gap-2 mb-3">
              <span v-if="otpRefCode" class="otp-ref-pill">
                <i class="bi bi-hash me-1"></i>รหัสอ้างอิง (Ref): <strong>{{ otpRefCode }}</strong>
              </span>
              <span
                class="otp-timer-pill"
                :class="{ 'is-expired': otpSecondsLeft <= 0 }"
              >
                <i class="bi bi-stopwatch-fill me-1"></i>
                <template v-if="otpSecondsLeft > 0">
                  เหลือเวลา {{ formattedOtpTimer }} นาที
                </template>
                <template v-else>
                  รหัส OTP หมดอายุแล้ว
                </template>
              </span>
            </div>

            <form @submit.prevent="submitOtpCode" novalidate>
              <!-- 6 Digit OTP Boxes -->
              <div
                class="d-flex justify-content-center gap-2 mb-3 otp-boxes-wrap"
                :class="{ 'otp-shake': otpShake }"
              >
                <input
                  v-for="(_, idx) in 6"
                  :key="'otp-' + idx"
                  :ref="(el) => setOtpBoxRef(el, idx)"
                  :value="otpDigits[idx]"
                  type="text"
                  inputmode="numeric"
                  maxlength="1"
                  autocomplete="one-time-code"
                  class="otp-digit-box text-center fw-bold"
                  :class="{
                    'is-filled': otpDigits[idx] !== '',
                    'is-error': !!otpErrorMsg
                  }"
                  :disabled="otpVerifying || (!otpIsTotp && otpSecondsLeft <= 0)"
                  @keydown="onOtpKeydown($event, idx)"
                  @input="onOtpInput($event, idx)"
                  @paste="onOtpPaste($event)"
                  @focus="$event.target.select()"
                />
              </div>

              <!-- Error Message -->
              <transition name="fade">
                <div v-if="otpErrorMsg" class="forgot-error-msg text-center mb-3">
                  <i class="bi bi-exclamation-circle-fill me-1"></i>
                  <span>{{ otpErrorMsg }}</span>
                </div>
              </transition>

              <!-- Action Buttons -->
              <div class="d-flex justify-content-center flex-wrap gap-2 mt-3">
                <button
                  type="button"
                  class="btn-cancel-pill"
                  @click="closeOtpModal"
                  :disabled="otpVerifying"
                >
                  ยกเลิก
                </button>

                <button
                  v-if="!otpIsTotp && otpSecondsLeft <= 0"
                  type="button"
                  class="btn-resend-pill"
                  @click="resendOtp"
                  :disabled="loading || otpVerifying"
                >
                  <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>
                  <i v-else class="bi bi-arrow-clockwise me-1"></i>
                  ส่งรหัสใหม่
                </button>

                <button
                  v-else
                  type="submit"
                  class="btn-signin-pill btn-forgot-submit"
                  :disabled="otpVerifying || otpCodeString.length < 6"
                >
                  <span v-if="otpVerifying" class="spinner-border spinner-border-sm me-2"></span>
                  <i v-else class="bi bi-shield-check me-2"></i>
                  {{ otpVerifying ? 'กำลังตรวจสอบ...' : 'ยืนยัน' }}
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </transition>

    <!-- Custom Cloud-Wave Alert / Status Modal (Success / Warning / Error) -->
    <transition name="modal-pop">
      <div
        v-if="statusModal.open"
        class="forgot-backdrop d-flex align-items-center justify-content-center p-3"
        @click.self="closeStatusModal"
      >
        <div
          class="forgot-modal-card status-modal-card position-relative overflow-hidden"
          role="alertdialog"
          aria-modal="true"
        >
          <!-- Purple Cloud-Wave Header -->
          <div class="forgot-header position-relative">
            <div class="forgot-header-glow" aria-hidden="true"></div>
            <button
              v-if="!statusModal.autoClose"
              type="button"
              class="btn-forgot-close"
              @click="closeStatusModal"
              aria-label="ปิดหน้าต่าง"
            >
              <i class="bi bi-x-lg"></i>
            </button>

            <svg
              class="forgot-cloud-wave"
              viewBox="0 0 500 95"
              preserveAspectRatio="none"
              aria-hidden="true"
            >
              <path
                fill="#ffffff"
                d="M0,62 C38,36 88,38 122,64 C158,30 222,26 262,58 C302,28 368,30 404,62 C436,42 472,42 500,58 L500,95 L0,95 Z"
              />
            </svg>

            <!-- Floating Status Crest Icon -->
            <div
              class="forgot-floating-icon"
              :class="{
                'is-success': statusModal.type === 'success',
                'is-warning': statusModal.type === 'warning',
                'is-error': statusModal.type === 'error'
              }"
            >
              <i
                class="bi"
                :class="
                  statusModal.type === 'success'
                    ? 'bi-check-lg'
                    : statusModal.type === 'warning'
                      ? 'bi-exclamation-triangle-fill'
                      : 'bi-x-lg'
                "
              ></i>
            </div>
          </div>

          <!-- Modal Body -->
          <div class="forgot-body px-4 pb-4 pt-2 text-center">
            <h4
              class="forgot-title mb-2"
              :class="{
                'text-status-success': statusModal.type === 'success',
                'text-status-warning': statusModal.type === 'warning',
                'text-status-error': statusModal.type === 'error'
              }"
            >
              {{ statusModal.title }}
            </h4>
            <p class="forgot-subtitle status-modal-text mb-4">
              {{ statusModal.message }}
            </p>

            <div v-if="statusModal.autoClose" class="status-progress-track mx-auto mb-1">
              <div class="status-progress-bar"></div>
            </div>
            <button
              v-else
              ref="statusOkBtnRef"
              type="button"
              class="btn-signin-pill"
              @click="closeStatusModal"
            >
              ตกลง
            </button>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>

<script setup>
import { computed, nextTick, reactive, ref, onMounted, onUnmounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import axios from 'axios';
import cnmhLogo from '../../assets/logo-cnmh-nobg.png';

const router = useRouter();
const route = useRoute();
const loading = ref(false);
const errorMessage = ref('');
const showPassword = ref(false);
const rememberMe = ref(false);
const backendUrl = import.meta.env.VITE_BACKEND_URL || '';

// Custom Cloud-Wave Alert / Status Modal State
const statusOkBtnRef = ref(null);
let statusTimer = null;
let statusResolveCallback = null;
const statusModal = reactive({
  open: false,
  type: 'error',
  title: '',
  message: '',
  autoClose: false
});

const openStatusModal = ({ type = 'error', title = '', message = '', autoCloseMs = 0, onClose = null }) => {
  if (statusTimer) {
    clearTimeout(statusTimer);
    statusTimer = null;
  }
  statusModal.type = type;
  statusModal.title = title;
  statusModal.message = message;
  statusModal.autoClose = autoCloseMs > 0;
  statusModal.open = true;
  statusResolveCallback = onClose;

  if (autoCloseMs > 0) {
    statusTimer = setTimeout(() => {
      closeStatusModal();
    }, autoCloseMs);
  } else {
    nextTick(() => {
      statusOkBtnRef.value?.focus();
    });
  }
};

const closeStatusModal = () => {
  if (statusTimer) {
    clearTimeout(statusTimer);
    statusTimer = null;
  }
  if (!statusModal.open) return;
  statusModal.open = false;
  const cb = statusResolveCallback;
  statusResolveCallback = null;
  if (typeof cb === 'function') {
    cb();
  }
};

const onGlobalKeydown = (e) => {
  if (e.key === 'Escape') {
    if (statusModal.open && !statusModal.autoClose) {
      closeStatusModal();
    } else if (showForgotModal.value && !forgotLoading.value) {
      closeForgotModal();
    } else if (showOtpModal.value && !otpVerifying.value) {
      closeOtpModal();
    }
  }
};

// OTP / Google Authenticator Modal State
const showOtpModal = ref(false);
const otpTempToken = ref('');
const otpRefCode = ref('');
const otpIsTotp = ref(false);
const otpDigits = ref(['', '', '', '', '', '']);
const otpBoxRefs = ref([]);
const otpVerifying = ref(false);
const otpErrorMsg = ref('');
const otpShake = ref(false);
const otpSecondsLeft = ref(60);
let otpTimerInterval = null;

const otpCodeString = computed(() => otpDigits.value.join(''));
const formattedOtpTimer = computed(() => {
  const s = Math.max(0, otpSecondsLeft.value);
  const mins = Math.floor(s / 60);
  const secs = s % 60;
  return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
});

const setOtpBoxRef = (el, idx) => {
  if (el) {
    otpBoxRefs.value[idx] = el;
  }
};

const clearOtpTimer = () => {
  if (otpTimerInterval) {
    clearInterval(otpTimerInterval);
    otpTimerInterval = null;
  }
};

onUnmounted(() => {
  clearOtpTimer();
  if (statusTimer) {
    clearTimeout(statusTimer);
    statusTimer = null;
  }
  window.removeEventListener('keydown', onGlobalKeydown);
});

// Forgot Password Modal State
const showForgotModal = ref(false);
const forgotRawCid = ref('');
const forgotLoading = ref(false);
const forgotErrorMsg = ref('');
const forgotSuccessMsg = ref('');
const forgotCidInputRef = ref(null);

const formattedForgotCid = computed(() => {
  const d = forgotRawCid.value;
  if (!d) return '';
  const p1 = d.slice(0, 1);
  const p2 = d.slice(1, 5);
  const p3 = d.slice(5, 10);
  const p4 = d.slice(10, 12);
  const p5 = d.slice(12, 13);
  return [p1, p2, p3, p4, p5].filter(Boolean).join('-');
});

const REMEMBER_USER_KEY = 'hosoffice_saved_username';

const form = reactive({
  username: '',
  password: ''
});

onMounted(() => {
  window.addEventListener('keydown', onGlobalKeydown);
  const savedUser = localStorage.getItem(REMEMBER_USER_KEY);
  if (savedUser) {
    form.username = savedUser;
    rememberMe.value = true;
  }

  if (route.query.token) {
    localStorage.setItem('user_token', route.query.token);
    localStorage.setItem('user_name', decodeURIComponent(route.query.name || ''));
    localStorage.setItem('last_activity', Date.now());

    openStatusModal({
      type: 'success',
      title: 'เข้าสู่ระบบสำเร็จ!',
      message: `สวัสดีคุณ ${decodeURIComponent(route.query.name || '')}`,
      autoCloseMs: 1800,
      onClose: () => {
        const redirectPath = route.query.redirect || '/home-backoffice';
        router.replace(redirectPath);
      }
    });
  } else if (route.query.error) {
    let errorMsg = 'เกิดข้อผิดพลาดในการเชื่อมต่อกับ Provider ID';
    if (route.query.error === 'not_found') {
      errorMsg = 'ไม่พบข้อมูลบุคลากรในระบบ HOSOffice ของเรา (ไม่มีสิทธิ์เข้าใช้งาน)';
      if (route.query.debug_cid) {
        errorMsg += `\n(ข้อมูลอ้างอิงจากหมอพร้อม: ${route.query.debug_cid})`;
      }
    } else if (route.query.error === 'no_cid') {
      errorMsg = 'ไม่พบเลขบัตรประชาชนจากระบบ MOPH';
    } else if (route.query.error === 'profile_failed') {
      errorMsg = 'ไม่สามารถดึงข้อมูลส่วนตัวจาก MOPH ได้';
    }

    openStatusModal({
      type: 'error',
      title: 'ไม่สามารถเข้าใช้งานได้',
      message: errorMsg,
      onClose: () => {
        router.replace('/login');
      }
    });
  }
});

const syncRememberUsername = () => {
  if (rememberMe.value && form.username.trim()) {
    localStorage.setItem(REMEMBER_USER_KEY, form.username.trim());
  } else {
    localStorage.removeItem(REMEMBER_USER_KEY);
  }
};

const openOtpDialog = (token, isTotpFlag, refCode = '') => {
  clearOtpTimer();
  otpTempToken.value = token;
  otpRefCode.value = String(refCode || '').trim();
  otpIsTotp.value = Boolean(isTotpFlag);
  otpDigits.value = ['', '', '', '', '', ''];
  otpErrorMsg.value = '';
  otpVerifying.value = false;
  otpSecondsLeft.value = 60;
  showOtpModal.value = true;

  if (!otpIsTotp.value) {
    const expiryTime = Date.now() + 60 * 1000;
    otpTimerInterval = setInterval(() => {
      const remaining = Math.max(0, Math.ceil((expiryTime - Date.now()) / 1000));
      otpSecondsLeft.value = remaining;
      if (remaining <= 0) {
        clearOtpTimer();
        otpErrorMsg.value = 'รหัส OTP หมดอายุแล้ว กรุณากดปุ่ม "ส่งรหัสใหม่"';
      }
    }, 500);
  }

  nextTick(() => {
    otpBoxRefs.value[0]?.focus();
  });
};

const closeOtpModal = () => {
  if (otpVerifying.value) return;
  clearOtpTimer();
  showOtpModal.value = false;
};

const triggerOtpShake = () => {
  otpShake.value = false;
  nextTick(() => {
    otpShake.value = true;
    setTimeout(() => {
      otpShake.value = false;
    }, 450);
  });
};

const onOtpKeydown = (e, idx) => {
  if (e.key === 'Backspace') {
    if (otpDigits.value[idx] !== '') {
      otpDigits.value[idx] = '';
      e.preventDefault();
    } else if (idx > 0) {
      otpDigits.value[idx - 1] = '';
      otpBoxRefs.value[idx - 1]?.focus();
      e.preventDefault();
    }
  } else if (e.key === 'ArrowLeft' && idx > 0) {
    otpBoxRefs.value[idx - 1]?.focus();
    e.preventDefault();
  } else if (e.key === 'ArrowRight' && idx < 5) {
    otpBoxRefs.value[idx + 1]?.focus();
    e.preventDefault();
  }
};

const onOtpInput = (e, idx) => {
  const val = String(e.target.value || '').replace(/\D/g, '').slice(-1);
  otpDigits.value[idx] = val;
  e.target.value = val;
  if (otpErrorMsg.value) {
    otpErrorMsg.value = '';
  }

  if (val !== '' && idx < 5) {
    otpBoxRefs.value[idx + 1]?.focus();
  }

  if (otpDigits.value.every((d) => d !== '')) {
    submitOtpCode();
  }
};

const onOtpPaste = (e) => {
  e.preventDefault();
  const pasted = String(e.clipboardData?.getData('text') || '')
    .replace(/\D/g, '')
    .slice(0, 6);
  if (!pasted) return;

  if (otpErrorMsg.value) {
    otpErrorMsg.value = '';
  }

  for (let i = 0; i < 6; i++) {
    otpDigits.value[i] = pasted[i] || '';
  }

  const focusIdx = Math.min(pasted.length, 5);
  nextTick(() => {
    otpBoxRefs.value[focusIdx]?.focus();
    if (pasted.length === 6) {
      submitOtpCode();
    }
  });
};

const submitOtpCode = async () => {
  const otp = otpCodeString.value;
  if (otp.length !== 6 || !/^\d{6}$/.test(otp)) {
    otpErrorMsg.value = 'กรุณากรอกรหัสตัวเลขให้ครบ 6 หลัก';
    triggerOtpShake();
    return;
  }
  if (!otpIsTotp.value && otpSecondsLeft.value <= 0) {
    otpErrorMsg.value = 'รหัส OTP หมดอายุแล้ว กรุณากดปุ่ม "ส่งรหัสใหม่"';
    return;
  }

  otpVerifying.value = true;
  otpErrorMsg.value = '';

  try {
    const otpResponse = await axios.post('/backend/verify_otp.php', {
      temp_token: otpTempToken.value,
      otp,
      is_totp: otpIsTotp.value
    });

    if (otpResponse.data.success) {
      clearOtpTimer();
      showOtpModal.value = false;
      const data = otpResponse.data;
      localStorage.setItem('user_token', data.token);
      localStorage.setItem('user_name', data.user.name);
      localStorage.setItem('last_activity', Date.now());

      openStatusModal({
        type: 'success',
        title: 'เข้าสู่ระบบสำเร็จ!',
        message: `สวัสดีคุณ ${data.user.name}`,
        autoCloseMs: 1800,
        onClose: () => {
          const redirectPath = route.query.redirect || '/home-backoffice';
          router.push(redirectPath);
        }
      });
    } else {
      otpErrorMsg.value = otpResponse.data.message || 'รหัสยืนยันไม่ถูกต้อง';
      triggerOtpShake();
      otpDigits.value = ['', '', '', '', '', ''];
      nextTick(() => otpBoxRefs.value[0]?.focus());
    }
  } catch (error) {
    otpErrorMsg.value = error.response?.data?.message || 'เกิดข้อผิดพลาดในการตรวจสอบรหัส OTP';
    triggerOtpShake();
    otpDigits.value = ['', '', '', '', '', ''];
    nextTick(() => otpBoxRefs.value[0]?.focus());
  } finally {
    otpVerifying.value = false;
  }
};

const resendOtp = async () => {
  clearOtpTimer();
  showOtpModal.value = false;
  await handleLogin();
};

const handleLogin = async () => {
  errorMessage.value = '';
  if (!form.username.trim() || !form.password) {
    const missingMsg = !form.username.trim() && !form.password
      ? 'กรุณากรอกชื่อผู้ใช้งาน (Username) และรหัสผ่าน (Password)'
      : !form.username.trim()
        ? 'กรุณากรอกชื่อผู้ใช้งาน (Username)'
        : 'กรุณากรอกรหัสผ่าน (Password)';
    errorMessage.value = missingMsg;
    openStatusModal({
      type: 'warning',
      title: 'ข้อมูลไม่ครบถ้วน',
      message: missingMsg
    });
    return;
  }

  loading.value = true;
  syncRememberUsername();

  try {
    const response = await axios.post('/backend/login.php', {
      username: form.username.trim(),
      password: form.password
    });

    if (response.data.success) {
      if (response.data.require_otp) {
        openOtpDialog(
          response.data.temp_token,
          response.data.is_totp || false,
          response.data.otp_ref || ''
        );
      } else {
        // --- Normal Flow ---
        localStorage.setItem('user_token', response.data.token);
        localStorage.setItem('user_name', response.data.user.name);
        localStorage.setItem('last_activity', Date.now());

        openStatusModal({
          type: 'success',
          title: 'เข้าสู่ระบบสำเร็จ!',
          message: `สวัสดีคุณ ${response.data.user.name}`,
          autoCloseMs: 1800,
          onClose: () => {
            const redirectPath = route.query.redirect || '/home-backoffice';
            router.push(redirectPath);
          }
        });
      }
    } else {
      errorMessage.value = response.data.message;
      openStatusModal({
        type: 'warning',
        title: 'ไม่สามารถเข้าใช้งานได้',
        message: response.data.message
      });
    }
  } catch (error) {
    let msg = error.response?.data?.message || 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์';
    errorMessage.value = msg;
    openStatusModal({
      type: 'error',
      title: 'เข้าสู่ระบบไม่สำเร็จ',
      message: msg
    });
  } finally {
    loading.value = false;
  }
};

const handleForgotPassword = () => {
  forgotRawCid.value = '';
  forgotErrorMsg.value = '';
  forgotSuccessMsg.value = '';
  forgotLoading.value = false;
  showForgotModal.value = true;
  nextTick(() => {
    forgotCidInputRef.value?.focus();
  });
};

const closeForgotModal = () => {
  if (forgotLoading.value) return;
  showForgotModal.value = false;
};

const onForgotCidInput = (e) => {
  const digits = String(e.target.value || '').replace(/\D/g, '').slice(0, 13);
  forgotRawCid.value = digits;
  e.target.value = formattedForgotCid.value;
  if (forgotErrorMsg.value) {
    forgotErrorMsg.value = '';
  }
};

const submitForgotPassword = async () => {
  const cid = forgotRawCid.value;
  if (!cid) {
    forgotErrorMsg.value = 'กรุณากรอกเลขประจำตัวประชาชน';
    forgotCidInputRef.value?.focus();
    return;
  }
  if (cid.length !== 13) {
    forgotErrorMsg.value = 'กรุณากรอกเลขประจำตัวประชาชนให้ครบ 13 หลัก';
    forgotCidInputRef.value?.focus();
    return;
  }

  forgotLoading.value = true;
  forgotErrorMsg.value = '';

  try {
    const response = await axios.post('/backend/forgot_password.php', { cid });
    if (response.data.success) {
      forgotSuccessMsg.value = response.data.message || 'ส่งข้อมูลบัญชีผู้ใช้ไปยัง Line / หมอพร้อม เรียบร้อยแล้ว';
    } else {
      forgotErrorMsg.value = response.data.message || 'ไม่สามารถส่งข้อมูลได้ กรุณาลองใหม่อีกครั้ง';
    }
  } catch (error) {
    forgotErrorMsg.value =
      error.response?.data?.message || 'เกิดข้อผิดพลาด กรุณาตรวจสอบข้อมูลและลองใหม่อีกครั้ง';
  } finally {
    forgotLoading.value = false;
  }
};
</script>

<style scoped>
.login-page {
  min-height: 100vh;
  background: #ffffff;
  position: relative;
  overflow: hidden;
}

/* Main Floating Cloud Card */
.login-card {
  z-index: 1;
  width: 100%;
  max-width: 960px;
  min-height: 550px;
  border-radius: 24px;
  border: 1px solid rgba(98, 0, 234, 0.1);
  background: linear-gradient(135deg, #7b2ff7 0%, #5e00eb 48%, #3c099c 100%);
  box-shadow:
    0 24px 60px rgba(74, 12, 182, 0.18),
    0 6px 20px rgba(15, 23, 42, 0.06);
}

.card-glow-spot {
  position: absolute;
  top: -60px;
  right: 12%;
  width: 240px;
  height: 180px;
  background: radial-gradient(circle, rgba(56, 189, 248, 0.42) 0%, rgba(123, 47, 247, 0) 70%);
  pointer-events: none;
  z-index: 0;
}

.card-cloud-svg {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  z-index: 1;
  pointer-events: none;
}

.card-mobile-bg {
  position: absolute;
  inset: 10px 0;
  background: #ffffff;
  border-radius: 20px;
  z-index: 1;
}

.card-content-row {
  z-index: 2;
  min-height: 550px;
}

/* Left Form Panel */
.form-panel {
  max-width: 360px;
}

.mobile-logo {
  width: 110px;
  height: auto;
}

.hello-title {
  font-size: 2.35rem;
  font-weight: 800;
  color: #6a00f4;
  letter-spacing: 0.04em;
  line-height: 1.1;
}

.hello-subtitle {
  font-size: 0.88rem;
  color: #645c7c;
}

/* Floating Pill Inputs */
.pill-input-wrap {
  display: flex;
  align-items: center;
  background: #ffffff;
  border-radius: 999px;
  padding: 7px 14px 7px 12px;
  border: 1.5px solid rgba(114, 46, 235, 0.08);
  box-shadow:
    0 10px 26px rgba(98, 0, 234, 0.1),
    0 2px 6px rgba(98, 0, 234, 0.04);
  transition:
    border-color 0.25s ease,
    box-shadow 0.25s ease,
    transform 0.2s ease;
}

.pill-input-wrap:focus-within {
  border-color: rgba(108, 29, 242, 0.55);
  box-shadow:
    0 12px 28px rgba(98, 0, 234, 0.18),
    0 0 0 4px rgba(114, 46, 235, 0.1);
  transform: translateY(-1px);
}

.pill-icon-badge {
  width: 36px;
  height: 36px;
  border-radius: 12px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  background: linear-gradient(135deg, #9d4edd 0%, #5a00e6 100%);
  color: #ffffff;
  font-size: 1.05rem;
  box-shadow: 0 5px 12px rgba(98, 0, 234, 0.28);
}

.pill-input {
  border: none;
  background: transparent;
  outline: none;
  width: 100%;
  padding: 8px 12px;
  font-size: 0.95rem;
  color: #1f1933;
}

.pill-input::placeholder {
  color: #9e96b8;
  font-size: 0.9rem;
}

.btn-eye-toggle {
  border: none;
  background: transparent;
  color: #7c3aed;
  padding: 4px 8px;
  font-size: 1.08rem;
  line-height: 1;
  cursor: pointer;
  opacity: 0.78;
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.btn-eye-toggle:hover {
  opacity: 1;
  transform: scale(1.08);
}

/* Remember & Forgot Row */
.options-row {
  font-size: 0.8rem;
}

.remember-check {
  color: #7b6f9e;
  user-select: none;
}

.remember-checkbox {
  border-color: #b79ced;
  cursor: pointer;
}

.remember-checkbox:checked {
  background-color: #6200ea;
  border-color: #6200ea;
}

.forgot-link {
  color: #7b6f9e;
  font-weight: 500;
  transition: color 0.2s ease;
}

.forgot-link:hover {
  color: #5e00eb;
}

/* Primary Sign-In Pill Button */
.btn-signin-pill {
  min-width: 195px;
  padding: 11px 36px;
  border: none;
  border-radius: 999px;
  background: linear-gradient(90deg, #9d4edd 0%, #6507f2 52%, #480ca8 100%);
  color: #ffffff;
  font-size: 0.95rem;
  font-weight: 700;
  letter-spacing: 0.02em;
  box-shadow: 0 10px 24px rgba(98, 0, 234, 0.36);
  transition: transform 0.22s ease, box-shadow 0.22s ease, filter 0.22s ease;
}

.btn-signin-pill:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 14px 28px rgba(98, 0, 234, 0.46);
  filter: brightness(1.04);
}

.btn-signin-pill:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

/* Divider */
.divider-line {
  position: relative;
  text-align: center;
}

.divider-line::before {
  content: '';
  position: absolute;
  top: 50%;
  left: 8%;
  right: 8%;
  height: 1px;
  background: #ebe6f7;
}

.divider-line span {
  position: relative;
  background: #ffffff;
  padding: 0 12px;
  font-size: 0.76rem;
  color: #9e96b8;
}

/* Provider ID Pill Button */
.btn-provider-pill {
  background: #ffffff;
  border: 1.5px solid #10b981;
  color: #059669;
  border-radius: 999px;
  font-size: 0.88rem;
  box-shadow: 0 6px 16px rgba(16, 185, 129, 0.1);
  transition: all 0.25s ease;
}

.btn-provider-pill:hover {
  background: #10b981;
  color: #ffffff;
  transform: translateY(-1px);
  box-shadow: 0 8px 20px rgba(16, 185, 129, 0.26);
}

.provider-logo {
  height: 28px;
  width: auto;
}

/* Right Welcome Panel */
.welcome-col {
  align-self: stretch;
}

.welcome-panel {
  max-width: 400px;
  margin-top: 2px;
}

.welcome-logo {
  width: 225px;
  height: auto;
  margin-bottom: 10px;
  filter: url(#logoStickerOutline);
}

.welcome-title {
  font-size: 2.25rem;
  font-weight: 800;
  color: #6a00f4;
  letter-spacing: 0.01em;
  line-height: 1.15;
}

.welcome-desc {
  font-size: 0.84rem;
  font-weight: 500;
  line-height: 1.65;
  color: #645c7c;
}

/* Error Box */
.error-box {
  background-color: #fff5f5;
  color: #dc2626;
  padding: 10px 14px;
  border-radius: 14px;
  border-left: 4px solid #dc2626;
  font-size: 0.83rem;
}

/* Back Link */
.back-link {
  color: #7b6f9e;
  text-decoration: none;
  font-size: 0.84rem;
  font-weight: 500;
  transition: color 0.2s ease;
}

.back-link:hover {
  color: #5e00eb;
}

.cursor-pointer {
  cursor: pointer;
}

/* Custom Cloud-Wave Forgot Password Modal */
.forgot-backdrop {
  position: fixed;
  inset: 0;
  z-index: 2000;
  background: rgba(23, 11, 56, 0.45);
  backdrop-filter: blur(6px);
  -webkit-backdrop-filter: blur(6px);
}

.forgot-modal-card {
  width: 100%;
  max-width: 440px;
  background: #ffffff;
  border-radius: 26px;
  box-shadow:
    0 28px 65px rgba(58, 8, 150, 0.3),
    0 8px 20px rgba(15, 23, 42, 0.12);
}

.forgot-header {
  height: 128px;
  background: linear-gradient(135deg, #8b2cf5 0%, #5e00eb 52%, #3c099c 100%);
}

.forgot-header-glow {
  position: absolute;
  top: -35px;
  right: 12%;
  width: 150px;
  height: 120px;
  background: radial-gradient(circle, rgba(56, 189, 248, 0.42) 0%, rgba(123, 47, 247, 0) 70%);
  pointer-events: none;
}

.forgot-cloud-wave {
  position: absolute;
  bottom: -1px;
  left: 0;
  width: 100%;
  height: 62px;
  pointer-events: none;
  filter: drop-shadow(0 -5px 8px rgba(24, 0, 68, 0.18));
}

.btn-forgot-close {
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

.btn-forgot-close:hover:not(:disabled) {
  background: rgba(255, 255, 255, 0.32);
  transform: rotate(90deg);
}

.forgot-floating-icon {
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

.forgot-floating-icon.is-success {
  background: linear-gradient(135deg, #10b981 0%, #059669 100%);
  box-shadow: 0 10px 24px rgba(16, 185, 129, 0.34);
}

.forgot-floating-icon.is-warning {
  background: linear-gradient(135deg, #fbbf24 0%, #f97316 100%);
  box-shadow: 0 10px 24px rgba(249, 115, 22, 0.34);
}

.forgot-floating-icon.is-error {
  background: linear-gradient(135deg, #ff4d6d 0%, #e11d48 100%);
  box-shadow: 0 10px 24px rgba(225, 29, 72, 0.36);
}

.status-modal-card {
  max-width: 410px;
}

.text-status-success {
  color: #059669 !important;
}

.text-status-warning {
  color: #d97706 !important;
}

.text-status-error {
  color: #e11d48 !important;
}

.status-modal-text {
  white-space: pre-line;
  font-size: 0.94rem;
}

.status-progress-track {
  width: 160px;
  height: 5px;
  border-radius: 999px;
  background: #ede9fe;
  overflow: hidden;
}

.status-progress-bar {
  height: 100%;
  width: 100%;
  border-radius: 999px;
  background: linear-gradient(90deg, #9d4edd 0%, #5e00eb 100%);
  animation: statusShrink 1.8s linear forwards;
  transform-origin: left center;
}

@keyframes statusShrink {
  from {
    transform: scaleX(1);
  }
  to {
    transform: scaleX(0);
  }
}

.forgot-title {
  font-size: 1.55rem;
  font-weight: 800;
  color: #6a00f4;
  letter-spacing: -0.01em;
}

.forgot-subtitle {
  font-size: 0.87rem;
  line-height: 1.6;
  color: #5b5470;
}

.forgot-pill-wrap.is-invalid-pill {
  border-color: rgba(220, 38, 38, 0.55);
  box-shadow: 0 8px 22px rgba(220, 38, 38, 0.12);
}

.forgot-pill-wrap.is-complete-pill {
  border-color: rgba(16, 185, 129, 0.55);
}

.forgot-cid-input {
  font-size: 1.05rem;
  font-weight: 600;
  letter-spacing: 0.05em;
}

.forgot-cid-input::placeholder {
  font-weight: 400;
  letter-spacing: 0.04em;
}

.cid-count-badge {
  flex-shrink: 0;
  font-size: 0.74rem;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 999px;
  background: #f3effc;
  color: #7b6f9e;
  transition: all 0.2s ease;
}

.cid-count-badge.is-done {
  background: #dcfce7;
  color: #15803d;
}

.forgot-error-msg {
  background: #fff5f5;
  color: #dc2626;
  border-left: 3.5px solid #dc2626;
  border-radius: 12px;
  padding: 8px 12px;
  font-size: 0.81rem;
}

.btn-forgot-submit {
  min-width: 155px;
  padding: 10px 26px;
}

.btn-cancel-pill {
  min-width: 110px;
  padding: 10px 22px;
  border-radius: 999px;
  border: 1.5px solid #e4dcf7;
  background: #f8f6fe;
  color: #645c7c;
  font-size: 0.92rem;
  font-weight: 600;
  transition: all 0.2s ease;
}

.btn-cancel-pill:hover:not(:disabled) {
  background: #ede8fb;
  color: #480ca8;
}

/* Custom OTP / Authenticator Modal Styles */
.otp-modal-card {
  max-width: 460px;
}

.otp-ref-pill {
  display: inline-flex;
  align-items: center;
  padding: 5px 14px;
  border-radius: 999px;
  font-size: 0.8rem;
  font-weight: 600;
  background: #eef2ff;
  color: #4338ca;
  border: 1px solid #c7d2fe;
}

.otp-ref-pill strong {
  margin-left: 4px;
  font-weight: 800;
  letter-spacing: 0.06em;
  color: #4f46e5;
}

.otp-timer-pill {
  display: inline-flex;
  align-items: center;
  padding: 5px 14px;
  border-radius: 999px;
  font-size: 0.8rem;
  font-weight: 700;
  background: #f3ecff;
  color: #6a00f4;
  border: 1px solid #dfd2fc;
}

.otp-timer-pill.is-expired {
  background: #fef2f2;
  color: #dc2626;
  border-color: #fecaca;
}

.otp-digit-box {
  width: 50px;
  height: 58px;
  border-radius: 16px;
  border: 1.8px solid #e2d9f8;
  background: #ffffff;
  color: #3b0764;
  font-size: 1.5rem;
  outline: none;
  box-shadow:
    0 8px 20px rgba(98, 0, 234, 0.08),
    0 2px 5px rgba(98, 0, 234, 0.03);
  transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}

.otp-digit-box:focus {
  border-color: #6a00f4;
  background: #ffffff;
  box-shadow:
    0 12px 24px rgba(98, 0, 234, 0.16),
    0 0 0 4px rgba(114, 46, 235, 0.14);
  transform: translateY(-2px);
}

.otp-digit-box.is-filled {
  background: #faf7ff;
  border-color: #8b2cf5;
  color: #5e00eb;
}

.otp-digit-box.is-error {
  border-color: #ef4444;
  background: #fff5f5;
  color: #dc2626;
}

.otp-digit-box:disabled {
  background: #f5f3fa;
  opacity: 0.65;
  cursor: not-allowed;
}

.btn-resend-pill {
  min-width: 155px;
  padding: 10px 26px;
  border: none;
  border-radius: 999px;
  background: linear-gradient(90deg, #10b981 0%, #059669 100%);
  color: #ffffff;
  font-size: 0.94rem;
  font-weight: 700;
  box-shadow: 0 10px 22px rgba(16, 185, 129, 0.3);
  transition: transform 0.22s ease, box-shadow 0.22s ease;
}

.btn-resend-pill:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 14px 26px rgba(16, 185, 129, 0.4);
}

.otp-shake {
  animation: otpShakeAnim 0.42s ease-in-out;
}

@keyframes otpShakeAnim {
  0%, 100% {
    transform: translateX(0);
  }
  20% {
    transform: translateX(-7px);
  }
  40% {
    transform: translateX(7px);
  }
  60% {
    transform: translateX(-5px);
  }
  80% {
    transform: translateX(4px);
  }
}

@media (max-width: 420px) {
  .otp-digit-box {
    width: 43px;
    height: 52px;
    font-size: 1.3rem;
    border-radius: 13px;
  }
}

/* Modal Pop Transition */
.modal-pop-enter-active,
.modal-pop-leave-active {
  transition: opacity 0.25s ease;
}
.modal-pop-enter-active .forgot-modal-card {
  animation: popInCard 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}
.modal-pop-leave-active .forgot-modal-card {
  transition: transform 0.2s ease;
  transform: scale(0.95) translateY(8px);
}
.modal-pop-enter-from,
.modal-pop-leave-to {
  opacity: 0;
}

@keyframes popInCard {
  0% {
    opacity: 0;
    transform: scale(0.9) translateY(14px);
  }
  100% {
    opacity: 1;
    transform: scale(1) translateY(0);
  }
}

/* Transition */
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.35s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

@media (max-width: 991.98px) {
  .login-card {
    max-width: 460px;
    min-height: auto;
    padding: 6px 0;
  }
  .card-content-row {
    min-height: auto;
  }
}
</style>
