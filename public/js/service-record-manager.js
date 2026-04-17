// Add this to your existing EnhancedServiceManager class

handleServiceFormSubmission(event) {
    event.preventDefault();
    const form = event.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    const formData = new FormData(form);
    const machineId = document.getElementById('service-modal').dataset.machineId;
    const isEdit = form.dataset.serviceRecordId ? true : false;
    
    // Add machine_id to formData
    formData.append('machine_id', machineId);

    // Disable submit button and show loading state
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';

    // Prepare parts replaced data
    const partsData = [];
    const qtyInputs = form.querySelectorAll('input[name="qty[]"]');
    const particularInputs = form.querySelectorAll('input[name="particulars[]"]');
    const siDrInputs = form.querySelectorAll('input[name="si_dr_no[]"]');

    qtyInputs.forEach((input, index) => {
        if (input.value && particularInputs[index].value) {
            partsData.push({
                qty: input.value,
                particulars: particularInputs[index].value,
                si_dr_no: siDrInputs[index].value || null
            });
        }
    });

    formData.set('parts_replaced', JSON.stringify(partsData));

    // Get the API endpoint based on whether this is a create or update operation
    const endpoint = isEdit 
        ? `/service-records/${form.dataset.serviceRecordId}` 
        : '/service-records';

    // Send the request
    fetch(endpoint, {
        method: isEdit ? 'PUT' : 'POST',
        body: formData,
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            this.showNotification(data.message, 'success');
            
            // Update the UI
            this.updateMachineCard(machineId, data.service_record.machine);
            
            // Close the modal
            this.closeServiceModal();
            
            // Clear the form
            form.reset();
            
            // Refresh statistics if needed
            this.refreshStatistics();
        } else {
            throw new Error(data.message || 'Failed to save service record');
        }
    })
    .catch(error => {
        this.showNotification(error.message, 'error');
    })
    .finally(() => {
        // Re-enable submit button
        submitBtn.disabled = false;
        submitBtn.innerHTML = isEdit ? 'Update Service Record' : 'Complete Service';
    });
}

loadServiceRecord(serviceRecordId) {
    fetch(`/service-records/${serviceRecordId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const form = document.getElementById('service-form');
                const record = data.service_record;
                
                // Set form to edit mode
                form.dataset.serviceRecordId = record.id;
                
                // Fill form fields
                record.service_type.forEach(type => {
                    const checkbox = form.querySelector(`input[name="service_type[]"][value="${type}"]`);
                    if (checkbox) checkbox.checked = true;
                });
                
                if (record.other_service_type) {
                    const otherCheckbox = form.querySelector('input[name="service_type[]"][value="Others"]');
                    const otherText = form.querySelector('#other_service_text');
                    if (otherCheckbox && otherText) {
                        otherCheckbox.checked = true;
                        otherText.value = record.other_service_type;
                        otherText.classList.remove('hidden');
                    }
                }
                
                // Fill other fields
                form.querySelector('[name="identification_verification"]').value = record.identification_verification;
                form.querySelector('[name="root_cause_findings"]').value = record.root_cause_findings;
                form.querySelector('[name="action_taken"]').value = record.action_taken;
                form.querySelector(`[name="equipment_status"][value="${record.equipment_status}"]`).checked = true;
                form.querySelector('[name="recommendations"]').value = record.recommendations;
                form.querySelector('[name="approved_by"]').value = record.approved_by;
                form.querySelector('[name="service_engineer"]').value = record.service_engineer;
                
                // Handle parts replaced
                if (record.parts_replaced && record.parts_replaced.length > 0) {
                    const partsContainer = document.querySelector('#add-part').previousElementSibling;
                    partsContainer.innerHTML = ''; // Clear existing rows
                    
                    record.parts_replaced.forEach(part => {
                        this.addPartRow(part);
                    });
                }
                
                // Show existing images
                if (record.service_images && record.service_images.length > 0) {
                    const preview = document.getElementById('image-preview');
                    preview.innerHTML = '';
                    
                    record.service_images.forEach(imagePath => {
                        this.addImagePreview(imagePath, true);
                    });
                }
                
                // Update form submit button text
                const submitBtn = form.querySelector('button[type="submit"]');
                submitBtn.textContent = 'Update Service Record';
                
                // Show the modal
                document.getElementById('service-modal').classList.remove('hidden');
            } else {
                throw new Error(data.message || 'Failed to load service record');
            }
        })
        .catch(error => {
            this.showNotification(error.message, 'error');
        });
}

deleteServiceRecord(serviceRecordId) {
    Swal.fire({
        title: 'Are you sure?',
        text: "This action cannot be undone!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(`/service-records/${serviceRecordId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.showNotification(data.message, 'success');
                    // Remove the record from the UI or refresh the page
                    location.reload();
                } else {
                    throw new Error(data.message || 'Failed to delete service record');
                }
            })
            .catch(error => {
                this.showNotification(error.message, 'error');
            });
        }
    });
}