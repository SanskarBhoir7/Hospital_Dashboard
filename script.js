document.addEventListener('DOMContentLoaded', function () {

    // --- Navigation Logic ---
    const navItems = document.querySelectorAll('.nav-item');
    const sections = ['section-dashboard', 'section-doctors', 'section-patients', 'section-settings'];

    navItems.forEach(item => {
        item.addEventListener('click', function (e) {
            e.preventDefault();

            // 1. Remove active class from all nav items
            navItems.forEach(nav => nav.classList.remove('active'));

            // 2. Add active class to clicked item
            this.classList.add('active');

            // 3. Hide all sections
            sections.forEach(secId => {
                const el = document.getElementById(secId);
                if (el) el.style.display = 'none';
            });

            // 4. Show target section
            const targetId = this.getAttribute('data-section');
            const targetEl = document.getElementById(targetId);
            if (targetEl) {
                targetEl.style.display = 'block';
                // Trigger animation if using one
                targetEl.style.animation = 'fadeIn 0.3s ease';
            }
        });
    });

    // Modal Logic
    const bookingModal = document.getElementById('bookingModal');
    const bookBtn = document.getElementById('btnBookAppointment');
    const cancelModal = document.getElementById('btnCancelModal');
    const bookingForm = document.getElementById('bookingForm');

    if (bookBtn) {
        bookBtn.addEventListener('click', () => {
            bookingModal.classList.add('active');
        });
    }

    if (cancelModal) {
        cancelModal.addEventListener('click', () => {
            bookingModal.classList.remove('active');
        });
    }

    window.addEventListener('click', (e) => {
        if (e.target === bookingModal) {
            bookingModal.classList.remove('active');
        }
    });

    // Handle Booking Form Submit
    if (bookingForm) {
        bookingForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const formData = new FormData(this);
            formData.append('action', 'book_appointment');

            fetch('actions.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Appointment Booked Successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred.');
                });
        });
    }

    // Handle Cancellation
    document.querySelectorAll('.btn-cancel').forEach(button => {
        button.addEventListener('click', function () {
            if (confirm('Are you sure you want to cancel this appointment?')) {
                const appId = this.getAttribute('data-id');
                const formData = new FormData();
                formData.append('action', 'cancel_appointment');
                formData.append('appointment_id', appId);

                fetch('actions.php', {
                    method: 'POST',
                    body: formData
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Optimistically update UI
                            const row = this.closest('tr');
                            const badge = row.querySelector('.status-badge');
                            badge.className = 'status-badge status-cancelled';
                            badge.innerText = 'CANCELLED';
                            this.remove(); // Remove cancel button
                        } else {
                            alert('Error: ' + data.message);
                        }
                    })
                    .catch(error => console.error('Error:', error));
            }
        });
    });

    // --- NEW: Handle Doctor & Patient Modals ---
    const doctorModal = document.getElementById('doctorModal');
    const patientModal = document.getElementById('patientModal');
    const btnAddDoctor = document.getElementById('btnAddDoctor');
    const btnAddPatient = document.getElementById('btnAddPatient');

    if (btnAddDoctor) {
        btnAddDoctor.addEventListener('click', () => {
            doctorModal.classList.add('active');
        });
    }

    if (btnAddPatient) {
        btnAddPatient.addEventListener('click', () => {
            patientModal.classList.add('active');
        });
    }

    // Close modals on outside click
    window.addEventListener('click', (e) => {
        if (e.target === doctorModal) doctorModal.classList.remove('active');
        if (e.target === patientModal) patientModal.classList.remove('active');
    });

    // Handle Add Doctor Submit
    const doctorForm = document.getElementById('doctorForm');
    if (doctorForm) {
        doctorForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'add_doctor');

            fetch('actions.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert('Doctor Added Successfully');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
        });
    }

    // Handle Add Patient Submit
    const patientForm = document.getElementById('patientForm');
    if (patientForm) {
        patientForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'add_patient');

            fetch('actions.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert('Patient Registered Successfully');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
        });
    }

    // Handle Change Password Submit
    const changePassForm = document.getElementById('changePasswordForm');
    if (changePassForm) {
        changePassForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const formData = new FormData(this);
            const newPass = formData.get('new_password');
            const confirmPass = formData.get('confirm_password');

            if (newPass !== confirmPass) {
                alert('New passwords do not match!');
                return;
            }

            formData.append('action', 'change_password');

            fetch('actions.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Password updated successfully!');
                        this.reset();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred.');
                });
        });
    }

    // Initialize Charts if they exist
    // We expect global variables passed from PHP: chartDataDoctors, chartDataDepts

    if (typeof Chart !== 'undefined') {
        // Doctor Load Chart
        const ctxDoc = document.getElementById('doctorLoadChart').getContext('2d');
        if (ctxDoc && window.chartDataDoctors) {
            new Chart(ctxDoc, {
                type: 'bar',
                data: {
                    labels: window.chartDataDoctors.labels,
                    datasets: [{
                        label: 'Appointments',
                        data: window.chartDataDoctors.data,
                        backgroundColor: '#0f766e',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, grid: { display: false } } }
                }
            });
        }

        // Department Stats Chart
        const ctxDept = document.getElementById('deptStatsChart').getContext('2d');
        if (ctxDept && window.chartDataDepts) {
            new Chart(ctxDept, {
                type: 'doughnut',
                data: {
                    labels: window.chartDataDepts.labels,
                    datasets: [{
                        data: window.chartDataDepts.data,
                        backgroundColor: [
                            '#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'
                        ],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    cutout: '70%',
                    plugins: {
                        legend: { position: 'right' }
                    }
                }
            });
        }
    }
});
