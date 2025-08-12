// Job Posting System JavaScript

class JobPostingSystem {
  constructor() {
    this.jobs = [] // Jobs will now be fetched from the database
    this.currentUser = null
    this.currentUserRole = null // New property to track user role
    this.currentSort = "date"
    this.editingJobId = null
    this.apiUrl = "api" // Base URL for your PHP API endpoints

    // Filter states
    this.filterDateStart = ""
    this.filterDateEnd = ""
    this.filterColor = ""
    this.filterStatus = ""
    this.filterPort = ""
    this.filterSection = ""
    this.filterEntryNo = ""
    this.filterContainerSize = "" // New filter state

    this.init()
  }

  init() {
    this.bindEvents()
    this.showPage("loginPage")

    // Users must explicitly login through the login form
    console.log("System initialized - login required")
  }

  bindEvents() {
    // Login form
    document.getElementById("loginForm").addEventListener("submit", (e) => {
      e.preventDefault()
      this.handleLogin()
    })

    // Navigation
    document.getElementById("addJobBtn").addEventListener("click", () => {
      this.showPage("addJobPage")
    })

    document.getElementById("backToDashboard").addEventListener("click", async () => {
      this.showPage("dashboardPage")
      await this.fetchJobs() // Re-fetch jobs when returning to dashboard
    })

    document.getElementById("logoutBtn").addEventListener("click", () => {
      this.handleLogout()
    })

    // Add job form
    document.getElementById("addJobForm").addEventListener("submit", (e) => {
      e.preventDefault()
      this.handleAddJob()
    })

    // Table header sorting
    document.querySelectorAll(".sortable").forEach((header) => {
      header.addEventListener("click", () => {
        const sortField = header.dataset.sort
        this.toggleSort(sortField)
      })
    })

    // Modal close
    document.querySelector(".close").addEventListener("click", () => {
      this.closeModal()
    })

    // Close modal when clicking outside
    window.addEventListener("click", (e) => {
      const modal = document.getElementById("jobModal")
      if (e.target === modal) {
        this.closeModal()
      }
    })

    // Filter controls
    document.getElementById("filterDateStart").addEventListener("change", (e) => {
      this.filterDateStart = e.target.value
    })
    document.getElementById("filterDateEnd").addEventListener("change", (e) => {
      this.filterDateEnd = e.target.value
    })
    document.getElementById("filterColor").addEventListener("change", (e) => {
      this.filterColor = e.target.value
    })
    document.getElementById("filterStatus").addEventListener("change", (e) => {
      this.filterStatus = e.target.value
    })
    document.getElementById("filterPort").addEventListener("change", (e) => {
      this.filterPort = e.target.value
    })
    document.getElementById("filterSection").addEventListener("change", (e) => {
      this.filterSection = e.target.value
    })
    document.getElementById("filterEntryNo").addEventListener("input", (e) => {
      this.filterEntryNo = e.target.value
    })
    document.getElementById("filterContainerSize").addEventListener("change", (e) => {
      // New filter event
      this.filterContainerSize = e.target.value
    })

    document.getElementById("applyFiltersBtn").addEventListener("click", async () => {
      await this.fetchJobs() // Re-fetch jobs with current filters
    })

    document.getElementById("clearFiltersBtn").addEventListener("click", async () => {
      this.clearFilters()
      await this.fetchJobs() // Re-fetch jobs without filters
    })

    // Unlock Private Remarks button in modal
    document.getElementById("unlockPrivateRemarksBtn").addEventListener("click", () => {
      this.unlockPrivateRemarks()
    })

    // Edit Job Button in modal
    document.getElementById("editJobButton").addEventListener("click", () => {
      this.setModalEditMode(true)
    })

    // Download Report button
    document.getElementById("downloadReportBtn").addEventListener("click", () => {
      this.downloadReport()
    })

    // User management event listeners
    document.getElementById("addUserBtn").addEventListener("click", () => this.showUserModal())
    document.getElementById("closeUserModal").addEventListener("click", () => this.closeUserModal())
    document.getElementById("cancelUserBtn").addEventListener("click", () => this.closeUserModal())
    document.getElementById("saveUserBtn").addEventListener("click", () => this.handleAddUser())
    document.getElementById("manageUsersBtn").addEventListener("click", () => this.showUserManagementModal())
    document.getElementById("closeUserManagementModal").addEventListener("click", () => this.closeUserManagementModal())
    document.getElementById("closeUserManagementBtn").addEventListener("click", () => this.closeUserManagementModal())
    document.getElementById("closeEditUserModal").addEventListener("click", () => this.closeEditUserModal())
    document.getElementById("cancelEditUserBtn").addEventListener("click", () => this.closeEditUserModal())
    document.getElementById("saveEditUserBtn").addEventListener("click", () => this.handleEditUser())
  }

  async checkLoginStatus() {
    try {
      const response = await fetch(`${this.apiUrl}/auth.php`, {
        method: "GET",
        credentials: "include",
      })

      if (response.ok) {
        const text = await response.text()
        if (text.trim()) {
          try {
            const data = JSON.parse(text)
            if (data.authenticated) {
              this.currentUser = data.username
              this.currentUserRole = data.role
              this.updateAdminButtons()
              console.log("Authentication successful - User:", this.currentUser, "Role:", this.currentUserRole)
              return true // Return true for successful authentication
            } else {
              console.log("User not authenticated:", data.message)
              return false
            }
          } catch (parseError) {
            console.error("Failed to parse auth response:", parseError)
            return false
          }
        } else {
          console.log("Empty response from auth check")
          return false
        }
      } else {
        console.log("Auth check failed with status:", response.status)
        return false
      }
    } catch (error) {
      console.error("Auth check network error:", error)
      return false
    }
  }

  updateAdminButtons() {
    const addUserBtn = document.getElementById("addUserBtn")
    const manageUsersBtn = document.getElementById("manageUsersBtn")

    if (this.currentUserRole === "admin") {
      if (addUserBtn) addUserBtn.style.display = "inline-block"
      if (manageUsersBtn) manageUsersBtn.style.display = "inline-block"
      console.log("Admin buttons shown for user:", this.currentUser)
    } else {
      if (addUserBtn) addUserBtn.style.display = "none"
      if (manageUsersBtn) manageUsersBtn.style.display = "none"
      console.log("Admin buttons hidden for non-admin user:", this.currentUser)
    }
  }

  async handleLogin() {
    const username = document.getElementById("username").value
    const password = document.getElementById("password").value

    try {
      const response = await fetch(`${this.apiUrl}/login.php`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({ username, password }),
      })

      const data = await response.json()

      if (response.ok) {
        this.currentUser = data.user
        this.currentUserRole = data.role || "user" // Store user role in class property
        localStorage.setItem("loggedIn", "true") // Simple session indicator
        localStorage.setItem("username", data.user) // Store username
        localStorage.setItem("userRole", this.currentUserRole) // Store user role in localStorage
        this.showPage("dashboardPage")
        this.showNotification("Login successful!", "success")
        this.updateUIForUserRole() // Update UI based on user role
        await this.fetchJobs() // Fetch jobs after successful login
      } else {
        this.showNotification(data.message || "Login failed.", "error")
      }
    } catch (error) {
      console.error("Login error:", error)
      this.showNotification("An error occurred during login.", "error")
    }
  }

  async handleLogout() {
    try {
      const response = await fetch(`${this.apiUrl}/logout.php`, {
        method: "POST",
      })

      if (response.ok) {
        this.currentUser = null
        this.currentUserRole = null // Clear user role from class property
        localStorage.removeItem("loggedIn")
        localStorage.removeItem("username")
        localStorage.removeItem("userRole") // Clear user role from localStorage
        this.showPage("loginPage")
        document.getElementById("loginForm").reset()
        this.showNotification("Logged out successfully!", "success")
      } else {
        const data = await response.json()
        this.showNotification(data.message || "Logout failed.", "error")
      }
    } catch (error) {
      console.error("Logout error:", error)
      this.showNotification("An error occurred during logout.", "error")
    }
  }

  async handleAddJob() {
    const form = document.getElementById("addJobForm")
    const formData = new FormData(form) // Use FormData directly for file uploads

    try {
      const response = await fetch(`${this.apiUrl}/jobs.php`, {
        method: "POST",
        body: formData, // Send FormData directly
        // Do NOT set Content-Type header; browser will set it correctly for FormData
      })

      const data = await response.json()

      if (response.ok) {
        this.showNotification("Job added successfully!", "success")
        form.reset() // Reset the form
        const today = new Date().toISOString().split("T")[0]
        document.getElementById("jobDate").value = today
        this.showPage("dashboardPage")
        await this.fetchJobs() // Re-fetch jobs to update the list
      } else {
        this.showNotification(data.message || "Failed to add job.", "error")
      }
    } catch (error) {
      console.error("Add job error:", error)
      this.showNotification("An error occurred while adding the job.", "error")
    }
  }

  toggleSort(field) {
    this.currentSort = field
    this.renderJobs() // Re-render with current filters and new sort
  }

  sortJobs(jobs) {
    return [...jobs].sort((a, b) => {
      let aValue = a[this.currentSort]
      let bValue = b[this.currentSort]

      // Handle date sorting
      if (this.currentSort === "date") {
        aValue = new Date(aValue)
        bValue = new Date(bValue)
      }

      // Handle string sorting (case insensitive)
      if (typeof aValue === "string") {
        aValue = aValue.toLowerCase()
        bValue = bValue.toLowerCase()
      }

      if (aValue > bValue) return 1
      if (aValue < bValue) return -1
      return 0
    })
  }

  clearFilters() {
    this.filterDateStart = ""
    this.filterDateEnd = ""
    this.filterColor = ""
    this.filterStatus = ""
    this.filterPort = ""
    this.filterSection = ""
    this.filterEntryNo = ""
    this.filterContainerSize = "" // Reset new filter

    // Reset filter input fields
    document.getElementById("filterDateStart").value = ""
    document.getElementById("filterDateEnd").value = ""
    document.getElementById("filterColor").value = ""
    document.getElementById("filterStatus").value = ""
    document.getElementById("filterPort").value = ""
    document.getElementById("filterSection").value = ""
    document.getElementById("filterEntryNo").value = ""
    document.getElementById("filterContainerSize").value = "" // Reset new filter input
  }

  async fetchJobs() {
    const tbody = document.getElementById("jobsTableBody")
    tbody.innerHTML = `<tr><td colspan="9" class="loading">Loading jobs...</td></tr>` // Updated colspan

    const params = new URLSearchParams()
    if (this.filterDateStart) params.append("date_start", this.filterDateStart)
    if (this.filterDateEnd) params.append("date_end", this.filterDateEnd)
    if (this.filterColor) params.append("color", this.filterColor)
    if (this.filterStatus) params.append("status", this.filterStatus)
    if (this.filterPort) params.append("port", this.filterPort)
    if (this.filterSection) params.append("section", this.filterSection)
    if (this.filterEntryNo) params.append("entry_no", this.filterEntryNo)
    if (this.filterContainerSize) params.append("container_size", this.filterContainerSize) // Add new filter param

    try {
      const response = await fetch(`${this.apiUrl}/jobs.php?${params.toString()}`, {
        method: "GET",
        credentials: "include",
        headers: {
          "Content-Type": "application/json",
        },
      })

      console.log("Jobs API response status:", response.status)

      if (!response.ok) {
        if (response.status === 401) {
          this.showNotification("Please log in to view jobs", "error")
          window.location.href = "#login"
          return
        } else if (response.status === 403) {
          this.showNotification("Access denied. Please check your permissions.", "error")
          return
        }
        throw new Error(`HTTP error! status: ${response.status}`)
      }

      const responseText = await response.text()
      console.log("Jobs API raw response:", responseText)

      let data
      try {
        data = JSON.parse(responseText)
      } catch (parseError) {
        console.error("JSON parse error:", parseError)
        console.error("Response text:", responseText)
        throw new Error("Invalid JSON response from server")
      }

      console.log("Jobs data received:", data)
      if (data.debug_info) {
        console.log("Debug info:", data.debug_info)
        console.log("Total jobs in database:", data.total_jobs_in_db)
        console.log("Filtered jobs count:", data.filtered_count)
      }

      this.jobs = data.jobs || []
      this.renderJobs()
      this.updateStats()

      if (data.total_jobs_in_db === 0) {
        this.showNotification("No jobs found in database. Create your first job!", "info")
      } else if (this.jobs.length === 0 && data.total_jobs_in_db > 0) {
        this.showNotification("No jobs match your current filters. Try adjusting the filters.", "info")
      }
    } catch (error) {
      console.error("Fetch jobs error:", error)
      this.showNotification(`Failed to load jobs: ${error.message}`, "error")
      this.jobs = [] // Clear jobs on error
      this.renderJobs() // Render empty state
      this.updateStats()
    }
  }

  async viewJob(jobId) {
    try {
      const response = await fetch(`${this.apiUrl}/jobs.php?id=${jobId}`)
      const data = await response.json()

      if (!response.ok || !data.job) {
        this.showNotification(data.message || "Failed to fetch job details.", "error")
        return
      }

      const job = data.job
      this.editingJobId = jobId
      document.getElementById("modalTitle").textContent = "Job Details" // Changed title

      // Populate standard fields
      document.getElementById("editDate").value = job.job_date
      document.getElementById("editColor").value = job.color
      document.getElementById("editPort").value = job.port
      document.getElementById("editStatus").value = job.status
      document.getElementById("editEntryNo").value = job.entry_no
      document.getElementById("editContainerNo").value = job.container_no
      document.getElementById("editRemarks").value = job.remarks || ""
      document.getElementById("jobCreatedAt").textContent = this.formatDateTime(job.created_at)

      // Populate Section dropdown dynamically and set selected value
      const editSectionSelect = document.getElementById("editSection")
      editSectionSelect.innerHTML = "" // Clear existing options
      for (let i = 1; i <= 15; i++) {
        const option = document.createElement("option")
        option.value = i.toString()
        option.textContent = i.toString()
        if (job.section == i) {
          // Use == for loose comparison as job.section might be string
          option.selected = true
        }
        editSectionSelect.appendChild(option)
      }

      // Populate Container Size dropdown
      document.getElementById("editContainerSize").value = job.container_size || ""

      // Reset private remarks section to locked state
      document.getElementById("privateRemarksLocked").style.display = "block"
      document.getElementById("privateRemarksUnlocked").style.display = "none"
      document.getElementById("privateRemarksUnlockPasscode").value = ""
      document.getElementById("editPrivateRemarks").value = ""
      document.getElementById("editPrivateRemarksPasscode").value = ""

      // Populate PDF file display
      const pdfFileDisplay = document.getElementById("pdfFileDisplay")
      if (job.pdf_file_path) {
        const fileName = job.pdf_file_path.split("/").pop()
        pdfFileDisplay.innerHTML = `<a href="${job.pdf_file_path}" target="_blank" class="btn btn-info" style="font-size: 0.9rem; padding: 0.5rem 1rem;">View Current PDF: ${fileName}</a>`
      } else {
        pdfFileDisplay.innerHTML = `<p style="color: #666;">No PDF file attached.</p>`
      }
      // Clear the file input for edit modal
      document.getElementById("editPdfFile").value = ""

      // Set modal to view mode initially
      this.setModalEditMode(false)

      document.getElementById("jobModal").style.display = "block"
    } catch (error) {
      console.error("View job error:", error)
      this.showNotification("An error occurred while fetching job details.", "error")
    }
  }

  setModalEditMode(isEditMode) {
    const formElements = document.getElementById("editJobForm").elements
    for (let i = 0; i < formElements.length; i++) {
      const element = formElements[i]
      // Exclude the unlock passcode field from general edit mode toggle
      if (element.id === "privateRemarksUnlockPasscode") {
        continue
      }

      if (element.tagName === "INPUT" || element.tagName === "TEXTAREA") {
        element.readOnly = !isEditMode
      } else if (element.tagName === "SELECT") {
        element.disabled = !isEditMode
      }
    }

    // Handle private remarks section separately
    const privateRemarksUnlockedSection = document.getElementById("privateRemarksUnlocked")
    if (privateRemarksUnlockedSection.style.display === "block") {
      document.getElementById("editPrivateRemarks").readOnly = !isEditMode
      document.getElementById("editPrivateRemarksPasscode").readOnly = !isEditMode
    }

    // Enable/disable PDF file input in edit mode
    document.getElementById("editPdfFile").disabled = !isEditMode

    // Toggle buttons
    document.getElementById("editJobButton").style.display = isEditMode ? "none" : "inline-block"
    document.getElementById("saveJobChangesButton").style.display = isEditMode ? "inline-block" : "none"
  }

  async unlockPrivateRemarks() {
    const passcode = document.getElementById("privateRemarksUnlockPasscode").value
    if (!passcode) {
      this.showNotification("Please enter a passcode.", "warning")
      return
    }

    try {
      const response = await fetch(
        `${this.apiUrl}/jobs.php?action=get_private_remarks&id=${this.editingJobId}&passcode=${encodeURIComponent(passcode)}`,
      )
      const data = await response.json()

      if (response.ok) {
        document.getElementById("editPrivateRemarks").value = data.private_remarks || ""
        document.getElementById("privateRemarksLocked").style.display = "none"
        document.getElementById("privateRemarksUnlocked").style.display = "block"
        // If already in edit mode, make private remarks editable immediately
        if (document.getElementById("editJobButton").style.display === "none") {
          document.getElementById("editPrivateRemarks").readOnly = false
          document.getElementById("editPrivateRemarksPasscode").readOnly = false
        }
        this.showNotification("Private remarks unlocked!", "success")
      } else {
        this.showNotification(data.message || "Incorrect passcode.", "error")
      }
    } catch (error) {
      console.error("Unlock private remarks error:", error)
      this.showNotification("An error occurred while unlocking private remarks.", "error")
    }
  }

  async saveJobEdit() {
    const form = document.getElementById("editJobForm")
    const formData = new FormData(form) // Use FormData directly for file uploads

    // Manually append private remarks and passcode if the section is unlocked
    if (document.getElementById("privateRemarksUnlocked").style.display === "block") {
      formData.set("privateRemarks", document.getElementById("editPrivateRemarks").value)
      formData.set("privateRemarksPasscode", document.getElementById("editPrivateRemarksPasscode").value)
    } else {
      // If private remarks were not unlocked, ensure they are not sent or are sent as empty
      // This prevents accidentally clearing them if not interacted with
      formData.delete("privateRemarks")
      formData.delete("privateRemarksPasscode")
    }

    // Add the method spoofing field
    formData.append("_method", "PUT")

    // Remove the file input if no new file is selected to avoid sending empty file data
    if (document.getElementById("editPdfFile").files.length === 0) {
      formData.delete("pdfFile")
    }

    try {
      const response = await fetch(`${this.apiUrl}/jobs.php?id=${this.editingJobId}`, {
        method: "POST", // Change to POST for method spoofing
        body: formData, // Send FormData directly
        // Do NOT set Content-Type header; browser will set it correctly for FormData
      })

      const data = await response.json()

      if (response.ok) {
        this.showNotification("Job updated successfully!", "success")
        this.setModalEditMode(false) // Revert to view mode after saving
        await this.fetchJobs() // Re-fetch jobs to update the list
      } else {
        this.showNotification(data.message || "Failed to update job.", "error")
      }
    } catch (error) {
      console.error("Save job edit error:", error)
      this.showNotification("An error occurred while saving job changes.", "error")
    }
  }

  async deleteJob(jobId) {
    if (confirm("Are you sure you want to delete this job?")) {
      try {
        const response = await fetch(`${this.apiUrl}/jobs.php?id=${jobId}`, {
          method: "DELETE",
        })

        const data = await response.json()

        if (response.ok) {
          this.showNotification("Job deleted successfully!", "success")
          await this.fetchJobs() // Re-fetch jobs to update the list
        } else {
          this.showNotification(data.message || "Failed to delete job.", "error")
        }
      } catch (error) {
        console.error("Delete job error:", error)
        this.showNotification("An error occurred while deleting the job.", "error")
      }
    }
  }

  renderJobs() {
    const tbody = document.getElementById("jobsTableBody")

    if (this.jobs.length === 0) {
      tbody.innerHTML = `
              <tr>
                  <td colspan="9" class="empty-state">
                      <h3>No jobs found</h3>
                      <p>Click "Add New Job" to create your first job posting, or adjust filters.</p>
                  </td>
              </tr>
          `
      return
    }

    const sortedJobs = this.sortJobs(this.jobs)

    tbody.innerHTML = sortedJobs
      .map(
        (job) => `
          <tr>
              <td>${this.formatDate(job.job_date)}</td>
              <td>${job.entry_no}</td>
              <td>${job.container_no}</td>
              <td>${job.container_size || "N/A"}</td>
              <td>${job.port}</td>
              <td>${job.section}</td>
              <td><span class="status-badge status-${job.status.toLowerCase()}">${job.status}</span></td>
              <td>
                  <div style="display: flex; align-items: center; gap: 0.5rem;">
                      <div style="width: 20px; height: 20px; background-color: ${job.color.toLowerCase()}; border-radius: 50%; border: 1px solid #ddd;"></div>
                      ${job.color}
                  </div>
              </td>
              <td>
                  <button class="btn btn-info" onclick="jobSystem.viewJob(${job.id})" style="margin-right: 0.5rem; padding: 0.25rem 0.75rem; font-size: 0.8rem;">View/Edit</button>
                  <button class="btn btn-danger" onclick="jobSystem.deleteJob(${job.id})" style="padding: 0.25rem 0.75rem; font-size: 0.8rem;">Delete</button>
              </td>
          </tr>
      `,
      )
      .join("")
  }

  updateStats() {
    const totalJobs = this.jobs.length
    const activeJobs = this.jobs.filter((job) => job.status !== "Done").length

    document.getElementById("totalJobs").textContent = totalJobs
    document.getElementById("activeJobs").textContent = activeJobs
  }

  showPage(pageId) {
    // Hide all pages
    document.querySelectorAll(".page").forEach((page) => {
      page.classList.remove("active")
    })

    // Show selected page
    document.getElementById(pageId).classList.add("active")
  }

  closeModal() {
    document.getElementById("jobModal").style.display = "none"
    this.editingJobId = null
    // Ensure modal resets to view mode when closed
    this.setModalEditMode(false)
  }

  formatDate(dateString) {
    const date = new Date(dateString)
    return date.toLocaleDateString("en-US", {
      year: "numeric",
      month: "short",
      day: "numeric",
    })
  }

  formatDateTime(dateString) {
    const date = new Date(dateString)
    return date.toLocaleString("en-US", {
      year: "numeric",
      month: "short",
      day: "numeric",
      hour: "2-digit",
      minute: "2-digit",
    })
  }

  showNotification(message, type = "info") {
    // Create notification element
    const notification = document.createElement("div")
    notification.style.cssText = `
          position: fixed;
          top: 20px;
          right: 20px;
          padding: 1rem 1.5rem;
          border-radius: 4px;
          color: white;
          font-weight: 500;
          z-index: 1001;
          animation: slideIn 0.3s ease-out;
          max-width: 300px;
      `

    // Set background color based on type
    const colors = {
      success: "#28a745",
      error: "#dc3545",
      info: "#17a2b8",
      warning: "#ffc107",
    }
    notification.style.backgroundColor = colors[type] || colors.info
    notification.textContent = message

    // Add animation styles
    const style = document.createElement("style")
    style.textContent = `
          @keyframes slideIn {
              from { transform: translateX(100%); opacity: 0; }
              to { transform: translateX(0); opacity: 1; }
          }
      `
    document.head.appendChild(style)

    document.body.appendChild(notification)

    // Remove notification after 3 seconds
    setTimeout(() => {
      notification.remove()
      style.remove()
    }, 3000)
  }

  // New function to construct filter parameters for report download
  getFilterParams() {
    const params = new URLSearchParams()
    if (this.filterDateStart) params.append("date_start", this.filterDateStart)
    if (this.filterDateEnd) params.append("date_end", this.filterDateEnd)
    if (this.filterColor) params.append("color", this.filterColor)
    if (this.filterStatus) params.append("status", this.filterStatus)
    if (this.filterPort) params.append("port", this.filterPort)
    if (this.filterSection) params.append("section", this.filterSection)
    if (this.filterEntryNo) params.append("entry_no", this.filterEntryNo)
    if (this.filterContainerSize) params.append("container_size", this.filterContainerSize) // Add new filter param
    return params.toString()
  }

  // New function to trigger PDF report download
  downloadReport() {
    const filterQueryString = this.getFilterParams()
    // Open PDF in new tab to prevent navigation away from dashboard
    window.open(`${this.apiUrl}/report-pdf.php?${filterQueryString}`, "_blank")
  }

  // User management methods
  showUserModal() {
    if (this.currentUserRole !== "admin") {
      this.showNotification("Access denied. Admin privileges required.", "error")
      return
    }
    document.getElementById("userModal").style.display = "block"
    document.getElementById("addUserForm").reset()
  }

  closeUserModal() {
    document.getElementById("userModal").style.display = "none"
  }

  async handleAddUser() {
    const username = document.getElementById("newUsername").value.trim()
    const password = document.getElementById("newPassword").value
    const confirmPassword = document.getElementById("confirmPassword").value
    const role = document.getElementById("newUserRole") ? document.getElementById("newUserRole").value : "user"

    // Validation
    if (!username || !password || !confirmPassword) {
      this.showNotification("Please fill in all fields.", "error")
      return
    }

    if (password !== confirmPassword) {
      this.showNotification("Passwords do not match.", "error")
      return
    }

    if (password.length < 6) {
      this.showNotification("Password must be at least 6 characters long.", "error")
      return
    }

    try {
      const response = await fetch(`${this.apiUrl}/register.php`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({ username, password, role }),
      })

      const data = await response.json()

      if (response.ok) {
        this.showNotification(`User '${data.username}' created successfully with ${data.role} role!`, "success")
        this.closeUserModal()
      } else {
        this.showNotification(data.message || "Failed to create user.", "error")
      }
    } catch (error) {
      console.error("Add user error:", error)
      this.showNotification("An error occurred while creating the user.", "error")
    }
  }

  async showUserManagementModal() {
    console.log("Attempting to show user management modal...")
    console.log("Current user role:", this.currentUserRole)

    if (this.currentUserRole !== "admin") {
      console.log("Access denied - user is not admin")
      this.showNotification("Access denied. Admin privileges required.", "error")
      return
    }

    console.log("Opening user management modal...")
    const modal = document.getElementById("userManagementModal")
    if (modal) {
      modal.style.display = "block"
      console.log("Modal opened, loading users...")
      await this.loadUsers()
    } else {
      console.error("User management modal not found in DOM")
      this.showNotification("User management interface not available.", "error")
    }
  }

  closeUserManagementModal() {
    document.getElementById("userManagementModal").style.display = "none"
  }

  async loadUsers() {
    console.log("Loading users...")
    try {
      const response = await fetch(`${this.apiUrl}/users.php`, {
        method: "GET",
        headers: {
          "Content-Type": "application/json",
        },
        credentials: "include", // Ensure session cookies are sent with request
      })

      console.log("Response status:", response.status)
      const data = await response.json()
      console.log("Response data:", data)

      if (response.ok) {
        console.log("Users loaded successfully:", data.length, "users")
        this.displayUsers(data)
      } else {
        console.error("Failed to load users:", data.message)
        if (response.status === 401) {
          this.showNotification("Please log in to access user management.", "error")
        } else if (response.status === 403) {
          this.showNotification("Admin privileges required to manage users.", "error")
        } else {
          this.showNotification(data.message || "Failed to load users.", "error")
        }
      }
    } catch (error) {
      console.error("Load users error:", error)
      this.showNotification("Network error occurred while loading users.", "error")
    }
  }

  displayUsers(users) {
    const tbody = document.getElementById("usersTableBody")
    tbody.innerHTML = ""

    if (users.length === 0) {
      tbody.innerHTML = '<tr><td colspan="5" style="text-align: center;">No users found.</td></tr>'
      return
    }

    users.forEach((user) => {
      const row = document.createElement("tr")
      const createdDate = new Date(user.created_at).toLocaleDateString()

      row.innerHTML = `
        <td>${user.id}</td>
        <td>${user.username}</td>
        <td><span class="role-badge role-${user.role}">${user.role}</span></td>
        <td>${createdDate}</td>
        <td>
          <button class="btn btn-sm btn-primary" onclick="jobSystem.editUser(${user.id}, '${user.username}', '${user.role}')">Edit</button>
          <button class="btn btn-sm btn-danger" onclick="jobSystem.deleteUser(${user.id}, '${user.username}')">Delete</button>
        </td>
      `
      tbody.appendChild(row)
    })
  }

  editUser(id, username, role) {
    document.getElementById("editUserId").value = id
    document.getElementById("editUsername").value = username
    document.getElementById("editUserRole").value = role
    document.getElementById("editUserPassword").value = ""
    document.getElementById("editUserModal").style.display = "block"
  }

  closeEditUserModal() {
    document.getElementById("editUserModal").style.display = "none"
  }

  async handleEditUser() {
    const id = document.getElementById("editUserId").value
    const username = document.getElementById("editUsername").value.trim()
    const password = document.getElementById("editUserPassword").value
    const role = document.getElementById("editUserRole").value

    if (!username) {
      this.showNotification("Username is required.", "error")
      return
    }

    if (password && password.length < 6) {
      this.showNotification("Password must be at least 6 characters long.", "error")
      return
    }

    try {
      const updateData = { id: Number.parseInt(id), username, role }
      if (password) {
        updateData.password = password
      }

      const response = await fetch(`${this.apiUrl}/users.php`, {
        method: "PUT",
        headers: {
          "Content-Type": "application/json",
        },
        credentials: "include", // Add credentials to ensure session is sent
        body: JSON.stringify(updateData),
      })

      const data = await response.json()

      if (response.ok) {
        this.showNotification(`User '${data.username}' updated successfully!`, "success")
        this.closeEditUserModal()
        await this.loadUsers()
      } else {
        this.showNotification(data.message || "Failed to update user.", "error")
      }
    } catch (error) {
      console.error("Edit user error:", error)
      this.showNotification("An error occurred while updating the user.", "error")
    }
  }

  async deleteUser(id, username) {
    if (!confirm(`Are you sure you want to delete user '${username}'? This action cannot be undone.`)) {
      return
    }

    try {
      const response = await fetch(`${this.apiUrl}/users.php`, {
        method: "DELETE",
        headers: {
          "Content-Type": "application/json",
        },
        credentials: "include", // Add credentials to ensure session is sent
        body: JSON.stringify({ id: Number.parseInt(id) }),
      })

      const data = await response.json()

      if (response.ok) {
        this.showNotification(`User '${username}' deleted successfully!`, "success")
        await this.loadUsers()
      } else {
        this.showNotification(data.message || "Failed to delete user.", "error")
      }
    } catch (error) {
      console.error("Delete user error:", error)
      this.showNotification("An error occurred while deleting the user.", "error")
    }
  }

  // New method to update UI based on user role
  updateUIForUserRole() {
    const addUserBtn = document.getElementById("addUserBtn")
    const manageUsersBtn = document.getElementById("manageUsersBtn")

    if (addUserBtn) {
      if (this.currentUserRole === "admin") {
        addUserBtn.style.display = "inline-block"
      } else {
        addUserBtn.style.display = "none"
      }
    }

    if (manageUsersBtn) {
      if (this.currentUserRole === "admin") {
        manageUsersBtn.style.display = "inline-block"
      } else {
        manageUsersBtn.style.display = "none"
      }
    }
  }



  showLogin() {
    this.showPage("loginPage")
  }

  showDashboard() {
    this.showPage("dashboardPage")
  }
}

// Initialize the system
const jobSystem = new JobPostingSystem()
