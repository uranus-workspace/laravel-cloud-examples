export default defineNuxtConfig({
  compatibilityDate: "2026-12-01",
  devtools: { enabled: false },
  runtimeConfig: {
    // Read when the server starts, from NUXT_ADMIN_TOKEN and
    // NUXT_PUBLIC_BANNER, so changing them needs no new build.
    adminToken: "",
    public: {
      banner: "",
    },
  },
});
