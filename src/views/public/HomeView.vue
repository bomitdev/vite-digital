<template>
  <div class="bg-info-subtle text-dark min-vh-100">
    <div class="container-fluid p-0">
      <div class="home">
        <div id="carouselExample" class="carousel slide w-100 overflow-hidden" data-bs-ride="carousel">
          <div v-if="displayBanners.length > 1" class="carousel-indicators">
            <button
              v-for="(b, idx) in displayBanners"
              :key="'ind-' + idx"
              type="button"
              data-bs-target="#carouselExample"
              :data-bs-slide-to="idx"
              :class="{ active: idx === 0 }"
              :aria-current="idx === 0 ? 'true' : undefined"
              :aria-label="'Slide ' + (idx + 1)"
            ></button>
          </div>
          <div class="carousel-inner">
            <div
              v-for="(b, idx) in displayBanners"
              :key="'slide-' + (b.id || idx)"
              class="carousel-item"
              :class="{ active: idx === 0 }"
            >
              <img :src="b.image_url" class="d-block w-100" :alt="b.title || 'banner-' + (idx + 1)" />
            </div>
          </div>
          <button
            v-if="displayBanners.length > 1"
            class="carousel-control-prev"
            type="button"
            data-bs-target="#carouselExample"
            data-bs-slide="prev"
          >
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Previous</span>
          </button>
          <button
            v-if="displayBanners.length > 1"
            class="carousel-control-next"
            type="button"
            data-bs-target="#carouselExample"
            data-bs-slide="next"
          >
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Next</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import digital3Img from '../../components/img/digital3.png';
import digital2Img from '../../components/img/digital2.png';
import digitalImg from '../../components/img/digital.png';

export default {
  name: 'HomeView',
  data() {
    return {
      banners: [],
      defaultBanners: [
        { image_url: digital3Img, title: 'digital3' },
        { image_url: digital2Img, title: 'digital2' },
        { image_url: digitalImg, title: 'digital' }
      ]
    };
  },
  computed: {
    displayBanners() {
      return this.banners.length > 0 ? this.banners : this.defaultBanners;
    }
  },
  mounted() {
    this.fetchBanners();
  },
  methods: {
    async fetchBanners() {
      try {
        const res = await axios.get('/api-digital/home_banners.php');
        if (res.data?.status === 'success' && Array.isArray(res.data.data)) {
          this.banners = res.data.data;
        }
      } catch (e) {
        console.error('fetchBanners error:', e);
      }
    }
  }
};
</script>

<style scoped>
.container-fluid {
  background-color: #e3f8ff;
  margin: 0;
  padding: 0;
  font-family: Arial, sans-serif;
}

.home {
  text-align: center;
}

.carousel.slide {
  max-width: 100%;
  width: 100%;
  margin: 0 auto;
}

.carousel-inner img {
  width: 100%;
  max-height: calc(100vh - 64px);
  object-fit: cover;
}
</style>
