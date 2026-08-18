<template>
  <div class="min-h-screen bg-gradient-to-br from-slate-50 to-slate-100 py-12 px-4">
    <div class="max-w-2xl mx-auto">
      <div class="bg-white rounded-lg shadow-lg p-8">
        <h1 class="text-3xl font-bold text-slate-900 mb-2">Address Cleanup</h1>
        <p class="text-slate-600 mb-8">Upload your CSV file of addresses and we'll clean them up for you.</p>

        <form @submit.prevent="submit" class="space-y-6" v-if="!isComplete">
          <!-- File Input -->
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">
              CSV File
            </label>
            <div
              class="border-2 border-dashed border-slate-300 rounded-lg p-6 text-center hover:border-slate-400 transition cursor-pointer"
              @click="$refs.fileInput.click()"
              @drop.prevent="handleDrop"
              @dragover.prevent
            >
              <input
                ref="fileInput"
                type="file"
                accept=".csv,text/csv,application/csv"
                @change="handleFileChange"
                class="hidden"
              />
              <div v-if="form.file" class="text-slate-900 font-medium">
                {{ form.file.name }}
              </div>
              <div v-else class="text-slate-600">
                <p class="font-medium">Click to upload or drag and drop</p>
                <p class="text-sm">CSV files up to 10MB</p>
              </div>
            </div>
            <p v-if="errors.file" class="mt-2 text-sm text-red-600">{{ errors.file }}</p>
          </div>

          <!-- Email Input -->
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">
              Email Address
            </label>
            <input
              v-model="form.email"
              type="email"
              placeholder="your@email.com"
              class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
            />
            <p v-if="errors.email" class="mt-2 text-sm text-red-600">{{ errors.email }}</p>
          </div>

          <!-- Submit Button -->
          <button
            type="submit"
            :disabled="!form.file || !form.email || isLoading"
            class="w-full bg-blue-600 text-white font-medium py-2 px-4 rounded-lg hover:bg-blue-700 disabled:bg-slate-400 disabled:cursor-not-allowed transition"
          >
            <span v-if="isLoading" class="flex items-center justify-center">
              <svg class="animate-spin h-5 w-5 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              Processing...
            </span>
            <span v-else>Upload & Clean</span>
          </button>
        </form>

        <!-- Success Message -->
        <div v-else class="space-y-4">
          <div class="bg-green-50 border border-green-200 rounded-lg p-6">
            <p class="text-green-800 font-medium mb-2">✓ Upload successful!</p>
            <p class="text-green-700">Your file is being processed. We'll send you an email at <strong>{{ form.email }}</strong> when it's ready with a download link.</p>
          </div>

          <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
            <p class="text-sm text-blue-700">
              <strong>Session ID:</strong> {{ sessionId }}
            </p>
          </div>

          <button
            @click="resetForm"
            class="w-full bg-slate-600 text-white font-medium py-2 px-4 rounded-lg hover:bg-slate-700 transition"
          >
            Upload Another File
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'

const form = reactive({
  file: null,
  email: '',
})

const errors = ref({})
const isLoading = ref(false)
const isComplete = ref(false)
const sessionId = ref(null)

const handleFileChange = (e) => {
  form.file = e.target.files[0]
}

const handleDrop = (e) => {
  const files = e.dataTransfer.files
  if (files.length) {
    form.file = files[0]
  }
}

const getCsrfToken = () => {
  return document.querySelector('meta[name="csrf-token"]')?.content || ''
}

const submit = async () => {
  isLoading.value = true
  errors.value = {}

  const formData = new FormData()
  formData.append('file', form.file)
  formData.append('email', form.email)

  try {
    const response = await fetch('/upload-addresses', {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': getCsrfToken(),
      },
      body: formData,
    })

    const data = await response.json()

    if (!response.ok) {
      if (data.errors) {
        errors.value = data.errors
      } else {
        errors.value.general = data.message || 'Upload failed'
      }
    } else {
      sessionId.value = data.session_id
      isComplete.value = true
    }
  } catch (error) {
    errors.value.general = error.message || 'An error occurred'
  } finally {
    isLoading.value = false
  }
}

const resetForm = () => {
  form.file = null
  form.email = ''
  errors.value = {}
  isComplete.value = false
  sessionId.value = null
}
</script>
