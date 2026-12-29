// Client-side interactions and live price calculations

document.addEventListener('DOMContentLoaded', function () {
    const checkInInput = document.getElementById('check_in');
    const checkOutInput = document.getElementById('check_out');
    const nightsDisplay = document.getElementById('display_nights');
    const totalDisplay = document.getElementById('display_total');
    const roomCountDisplay = document.getElementById('display_room_count');
    const summaryBox = document.getElementById('selected_rooms_summary');
    const roomPicks = document.querySelectorAll('.room-pick');
    const bookingForm = document.getElementById('bookingForm');
    const quantityInput = document.getElementById('quantity');
    const voucherInput = document.getElementById('voucher_code');
    const dateOfBirthInput = document.getElementById('date_of_birth');
    const voucherDiscountRow = document.getElementById('voucher_discount_row');
    const voucherDiscountDisplay = document.getElementById('display_voucher_discount');
    if (dateOfBirthInput && !dateOfBirthInput.value && window.sessionStorage) {
        const savedDateOfBirth = sessionStorage.getItem('booking_date_of_birth');
        if (savedDateOfBirth) {
            dateOfBirthInput.value = savedDateOfBirth;
            sessionStorage.removeItem('booking_date_of_birth');
        }
    }

    function nightsFromDates() {
        if (!checkInInput || !checkOutInput || !checkInInput.value || !checkOutInput.value) {
            return 0;
        }
        const date1 = new Date(checkInInput.value);
        const date2 = new Date(checkOutInput.value);
        if (date2 <= date1) {
            return 0;
        }
        return Math.ceil(Math.abs(date2 - date1) / (1000 * 60 * 60 * 24));
    }

    function formatVnd(amount) {
        return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(amount);
    }

    function evaluateVoucherPreview(nights) {
        const code = voucherInput ? voucherInput.value.trim().toUpperCase() : '';
        const checkIn = checkInInput && checkInInput.value ? new Date(checkInInput.value + 'T00:00:00') : null;
        const checkOut = checkOutInput && checkOutInput.value ? new Date(checkOutInput.value + 'T00:00:00') : null;
        const invalid = function (message) {
            return { valid: false, rate: 0, message: message };
        };
        if (!code) {
            return { valid: true, rate: 0, message: '' };
        }
        if (!checkIn || !checkOut || nights < 1) {
            return invalid('Vui lòng chọn ngày nhận và trả phòng hợp lệ.');
        }

        if (code === 'EARLY15') {
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            return Math.round((checkIn - today) / 86400000) >= 7
                ? { valid: true, rate: 15, message: 'Giảm 15% tổng tiền phòng.' }
                : invalid('Mã EARLY15 chỉ áp dụng khi ngày nhận phòng còn ít nhất 7 ngày.');
        }
        if (code === 'LONGSTAY20') {
            return nights >= 4
                ? { valid: true, rate: 20, message: 'Giảm 20% tổng tiền phòng.' }
                : invalid('Mã LONGSTAY20 chỉ áp dụng cho kỳ nghỉ từ 4 đêm.');
        }
        if (code === 'BIRTHDAYSTAR') {
            if (!dateOfBirthInput || !dateOfBirthInput.value) {
                return invalid('Nhập ngày sinh để xác minh BIRTHDAYSTAR.');
            }
            const birthDate = new Date(dateOfBirthInput.value + 'T00:00:00');
            const month = birthDate.getMonth();
            const currentMonth = new Date(checkIn.getFullYear(), checkIn.getMonth(), 1);
            while (currentMonth < checkOut) {
                if (currentMonth.getMonth() === month) {
                    return { valid: true, rate: 10, message: 'Giảm 10% tổng tiền phòng trong tháng sinh nhật.' };
                }
                currentMonth.setMonth(currentMonth.getMonth() + 1);
            }
            return invalid('Mã BIRTHDAYSTAR chỉ áp dụng khi kỳ lưu trú có tháng sinh nhật của khách.');
        }
        if (code === 'FAMILYSTAR') {
            const eligible = Array.from(roomPicks).some(function (box) {
                return box.checked && ['4', '6'].includes(box.dataset.maxOccupancy);
            });
            return eligible
                ? { valid: true, rate: 0, message: 'Tặng buffet sáng cho bé dưới 6 tuổi; vui lòng báo lễ tân số lượng trẻ.' }
                : invalid('Mã FAMILYSTAR chỉ áp dụng cho phòng Deluxe 4 khách hoặc Executive 6 khách.');
        }
        if (code === 'ROMANTIC26') {
            const eligible = Array.from(roomPicks).some(function (box) {
                return box.checked && (box.dataset.roomType || '').toLowerCase().includes('vip suite');
            });
            return eligible && nights >= 2
                ? { valid: true, rate: 0, message: 'Tặng rượu vang, hoa hồng và nến thơm.' }
                : invalid('Mã ROMANTIC26 chỉ áp dụng cho phòng VIP Suite từ 2 đêm.');
        }
        return invalid('Mã voucher không hợp lệ hoặc đã ngừng áp dụng.');
    }

    function updateTotal(grossTotal, nights) {
        const voucher = evaluateVoucherPreview(nights);
        const discount = Math.round(grossTotal * voucher.rate / 100);
        if (totalDisplay) {
            totalDisplay.textContent = formatVnd(grossTotal - discount);
        }
        if (voucherDiscountRow && voucherDiscountDisplay) {
            voucherDiscountRow.classList.toggle('d-none', discount <= 0);
            voucherDiscountDisplay.textContent = '-' + formatVnd(discount);
        }
        const voucherFeedback = document.getElementById('voucher_feedback');
        if (voucherFeedback) {
            voucherFeedback.textContent = voucher.message;
            voucherFeedback.classList.toggle('text-danger', !voucher.valid);
            voucherFeedback.classList.toggle('text-success', voucher.valid && Boolean(voucher.message));
            voucherFeedback.classList.toggle('text-muted', voucher.valid && !voucher.message);
        }
    }

    function updatePrice() {
        const nights = nightsFromDates();
        if (nightsDisplay) {
            nightsDisplay.textContent = nights > 0 ? (nights + ' đêm') : 'Ngày trả phải sau ngày nhận';
        }

        if (roomPicks.length) {
            let nightly = 0;
            let count = 0;
            let summaryHtml = '';
            const selectedByType = {};
            roomPicks.forEach(function (box) {
                const roomLabel = box.closest('label');
                if (roomLabel) {
                    roomLabel.classList.toggle('border-primary', box.checked);
                    roomLabel.classList.toggle('bg-primary', box.checked);
                    roomLabel.classList.toggle('bg-opacity-10', box.checked);
                }
                if (box.checked) {
                    const price = parseFloat(box.dataset.price) || 0;
                    nightly += price;
                    count += 1;
                    summaryHtml += '<div class="d-flex justify-content-between small py-1 border-bottom"><span>' + (box.dataset.label || 'Phòng') + '</span><strong>' + formatVnd(price) + '/đêm</strong></div>';
                    if (box.dataset.roomCategory) {
                        selectedByType[box.dataset.roomCategory] = (selectedByType[box.dataset.roomCategory] || 0) + 1;
                    }
                }
            });
            document.querySelectorAll('[data-room-type-selected]').forEach(function (badge) {
                const selectedCount = selectedByType[badge.dataset.roomTypeSelected] || 0;
                badge.textContent = selectedCount + ' đã chọn';
            });
            if (summaryBox) {
                summaryBox.innerHTML = count
                    ? summaryHtml
                    : '<p class="text-muted small mb-0">Chưa chọn phòng. Hãy đánh dấu một hoặc nhiều phòng bên trái.</p>';
            }
            if (roomCountDisplay) {
                roomCountDisplay.textContent = String(count);
            }
            updateTotal(nights > 0 ? nightly * nights : 0, nights);
            return;
        }

        const pricePerNightInput = document.getElementById('price_per_night');
        if (!pricePerNightInput || !totalDisplay) {
            return;
        }
        const pricePerNight = parseFloat(pricePerNightInput.value) || 0;
        updateTotal(nights > 0 ? nights * pricePerNight : 0, nights);
    }

    if (checkInInput && checkOutInput) {
        checkInInput.addEventListener('change', function () {
            if (checkInInput.value) {
                const checkInDate = new Date(checkInInput.value);
                checkInDate.setDate(checkInDate.getDate() + 1);
                const minCheckOut = checkInDate.toISOString().split('T')[0];
                checkOutInput.min = minCheckOut;
                if (checkOutInput.value < minCheckOut) {
                    checkOutInput.value = minCheckOut;
                }
            }
            updatePrice();
            if (bookingForm && roomPicks.length) {
                const params = new URLSearchParams();
                params.set('check_in', checkInInput.value);
                params.set('check_out', checkOutInput.value);
                const typeInput = bookingForm.querySelector('input[name="room_type_id"]');
                if (typeInput && typeInput.value) {
                    params.set('room_type_id', typeInput.value);
                }
                roomPicks.forEach(function (box) {
                    if (box.checked) {
                        params.append('room_ids[]', box.value);
                    }
                });
                if (voucherInput && voucherInput.value.trim()) {
                    params.set('voucher_code', voucherInput.value.trim());
                }
                if (dateOfBirthInput && dateOfBirthInput.value && window.sessionStorage) {
                    sessionStorage.setItem('booking_date_of_birth', dateOfBirthInput.value);
                }
                window.location = 'booking.php?' + params.toString();
            }
        });

        checkOutInput.addEventListener('change', function () {
            updatePrice();
            if (bookingForm && roomPicks.length) {
                const params = new URLSearchParams();
                params.set('check_in', checkInInput.value);
                params.set('check_out', checkOutInput.value);
                const typeInput = bookingForm.querySelector('input[name="room_type_id"]');
                if (typeInput && typeInput.value) {
                    params.set('room_type_id', typeInput.value);
                }
                roomPicks.forEach(function (box) {
                    if (box.checked) {
                        params.append('room_ids[]', box.value);
                    }
                });
                if (voucherInput && voucherInput.value.trim()) {
                    params.set('voucher_code', voucherInput.value.trim());
                }
                if (dateOfBirthInput && dateOfBirthInput.value && window.sessionStorage) {
                    sessionStorage.setItem('booking_date_of_birth', dateOfBirthInput.value);
                }
                window.location = 'booking.php?' + params.toString();
            }
        });
        updatePrice();
    }

    roomPicks.forEach(function (box) {
        box.addEventListener('change', function () {
            let selectedCount = 0;
            roomPicks.forEach(function (room) {
                if (room.checked) {
                    selectedCount += 1;
                }
            });
            if (quantityInput) {
                quantityInput.value = String(Math.max(1, selectedCount));
            }
            updatePrice();
        });
    });
    if (voucherInput) {
        voucherInput.addEventListener('input', updatePrice);
    }
    if (dateOfBirthInput) {
        dateOfBirthInput.addEventListener('change', updatePrice);
    }

    if (bookingForm) {
        bookingForm.addEventListener('submit', function (e) {
            if (!roomPicks.length) {
                return;
            }
            let count = 0;
            roomPicks.forEach(function (box) {
                if (box.checked) {
                    count += 1;
                }
            });
            if (count < 1) {
                e.preventDefault();
                alert('Vui lòng chọn ít nhất một phòng.');
            }
        });
    }

    const searchPicks = document.querySelectorAll('.search-room-pick');
    const searchCount = document.getElementById('search_selected_count');
    const searchSubmit = document.getElementById('search_multi_submit');
    function updateSearchBar() {
        let count = 0;
        searchPicks.forEach(function (box) {
            if (box.checked) {
                count += 1;
            }
        });
        if (searchCount) {
            searchCount.textContent = String(count);
        }
        if (searchSubmit) {
            searchSubmit.disabled = count < 1;
        }
    }
    searchPicks.forEach(function (box) {
        box.addEventListener('change', updateSearchBar);
    });
    updateSearchBar();
});
