import { RECEIPT_CATEGORY_RULES } from './receipt-categories';

export function dashboardPage(config = {}) {
    return {
        modalTransaction: false,
        modalEditTransaction: false,
        modalAccount: false,
        modalCategory: false,
        modalTransfer: false,
        modalEditCategory: false,
        modalTxDetails: false,
        modalGoal: false,
        modalGoalContribute: false,

        // Фильтры ленты операций
        search: '',
        filterCategoryId: null,
        filterCategoryName: '',
        filterAccountId: null,
        filterAccountName: '',

        // Поля редактирования категории
        editCatId: null,
        editCatName: '',
        editCatType: 'expense',
        editCatColor: '#3b82f6',
        editCatLimit: '',

        // Форма редактирования операции
        editTx: {
            id: null,
            type: 'expense',
            account_id: '',
            to_account_id: '',
            category_id: '',
            amount: '',
            date: '',
            description: ''
        },

        // Пополнение / снятие с цели
        contributeGoal: {
            id: null,
            name: '',
            account_id: String(config.defaultAccountId || ''),
            current_amount: 0,
            amount: '',
            direction: 'deposit'
        },

        // Данные выбранной транзакции для просмотра
        selectedTx: {
            id: null,
            category: '',
            color: '#3b82f6',
            type: 'expense',
            amount: '',
            raw_amount: '',
            account: '',
            account_id: null,
            to_account_id: null,
            category_id: null,
            date: '',
            raw_date: '',
            created_at: '',
            description: '',
            receipt_url: null,
            receipt_is_pdf: false
        },

        // Состояние сканера чеков
        receiptScanner: {
            scanning: false,
            progress: 0,
            status: '',
            previewUrl: null,
            originalFile: null,
            isPdf: false,
            cropping: false,
            cropperInstance: null,
            rawText: ''
        },

        initDashboard() {
            if (new URLSearchParams(window.location.search).get('action') === 'new') {
                this.openNewTransaction();
                if (config.dashboardUrl) {
                    window.history.replaceState({}, '', config.dashboardUrl);
                }
            }
        },

        openNewTransaction() {
            this.resetReceiptScanner();
            this.modalTransaction = true;
            this.$nextTick(() => {
                if (this.$refs.newTxAmount) {
                    this.$refs.newTxAmount.focus();
                }
            });
        },

        handleHotkeys(e) {
            const tag = e.target.tagName;
            if (['INPUT', 'TEXTAREA', 'SELECT'].includes(tag) || e.target.isContentEditable) {
                if (e.key === 'Escape') {
                    e.target.blur();
                }
                return;
            }

            if (e.key === 'Escape') {
                if (this.modalTransaction) {
                    this.resetReceiptScanner();
                }
                this.modalTransaction = false;
                this.modalEditTransaction = false;
                this.modalAccount = false;
                this.modalCategory = false;
                this.modalTransfer = false;
                this.modalEditCategory = false;
                this.modalTxDetails = false;
                this.modalGoal = false;
                this.modalGoalContribute = false;
                return;
            }

            if (!e.ctrlKey && !e.metaKey && !e.altKey && (e.key.toLowerCase() === 'n' || e.key.toLowerCase() === 'т')) {
                e.preventDefault();
                this.openNewTransaction();
            }
        },

        openTxDetails(tx) {
            this.selectedTx = tx;
            this.modalTxDetails = true;
        },

        openEditTx() {
            this.editTx = {
                id: this.selectedTx.id,
                type: this.selectedTx.type,
                account_id: String(this.selectedTx.account_id || ''),
                to_account_id: String(this.selectedTx.to_account_id || ''),
                category_id: String(this.selectedTx.category_id || ''),
                amount: this.selectedTx.raw_amount || '',
                date: this.selectedTx.raw_date || '',
                description: this.selectedTx.description || ''
            };
            this.modalTxDetails = false;
            this.modalEditTransaction = true;
        },

        openEditCategory(cat) {
            this.editCatId = cat.id;
            this.editCatName = cat.name;
            this.editCatType = cat.type;
            this.editCatColor = cat.color || '#3b82f6';
            this.editCatLimit = cat.monthly_limit || '';
            this.modalEditCategory = true;
        },

        openGoalContribute(goal) {
            const rawAmount = goal?.current_amount ?? 0;
            const parsed = Number.parseFloat(String(rawAmount).replace(',', '.'));
            const safeAmount = Number.isFinite(parsed) ? parsed : 0;

            this.contributeGoal = {
                id: goal.id,
                name: goal.name,
                account_id: String(goal.account_id || config.defaultAccountId || ''),
                current_amount: safeAmount,
                amount: '',
                direction: 'deposit'
            };
            this.modalGoalContribute = true;
        },

        toggleCategoryFilter(id, name) {
            if (!id) return;
            if (this.filterCategoryId === id) {
                this.filterCategoryId = null;
                this.filterCategoryName = '';
            } else {
                this.filterCategoryId = id;
                this.filterCategoryName = name;
            }
        },

        toggleAccountFilter(id, name) {
            if (!id) return;
            if (this.filterAccountId === id) {
                this.filterAccountId = null;
                this.filterAccountName = '';
            } else {
                this.filterAccountId = id;
                this.filterAccountName = name;
            }
        },

        resetFilters() {
            this.filterCategoryId = null;
            this.filterCategoryName = '';
            this.filterAccountId = null;
            this.filterAccountName = '';
            this.search = '';
        },

        matchesTransaction(tx) {
            if (this.filterCategoryId !== null && Number(tx.category_id) !== Number(this.filterCategoryId)) {
                return false;
            }
            if (this.filterAccountId !== null) {
                const fromMatch = Number(tx.account_id) === Number(this.filterAccountId);
                const toMatch = tx.to_account_id !== null && Number(tx.to_account_id) === Number(this.filterAccountId);
                if (!fromMatch && !toMatch) {
                    return false;
                }
            }
            if (this.search.trim() !== '') {
                const q = this.search.toLowerCase();
                if (!String(tx.search_text || '').includes(q)) {
                    return false;
                }
            }
            return true;
        },

        // --- МОДУЛЬ СКАНИРОВАНИЯ И ОБРЕЗКИ ЧЕКОВ ---

        resetReceiptScanner() {
            this.destroyCropper();
            if (this.receiptScanner.previewUrl) {
                URL.revokeObjectURL(this.receiptScanner.previewUrl);
            }
            this.receiptScanner = {
                scanning: false,
                progress: 0,
                status: '',
                previewUrl: null,
                originalFile: null,
                isPdf: false,
                cropping: false,
                cropperInstance: null,
                rawText: ''
            };
            if (this.$refs.receiptInput) {
                this.$refs.receiptInput.value = '';
            }
        },

        destroyCropper() {
            if (this.receiptScanner.cropperInstance) {
                this.receiptScanner.cropperInstance.destroy();
                this.receiptScanner.cropperInstance = null;
            }
            this.receiptScanner.cropping = false;
        },

        replaceReceiptInputFile(blob, baseName) {
            if (!this.$refs.receiptInput || !blob) return null;
            const cleanName = String(baseName || 'receipt').replace(/\.[^.]+$/, '') + '.jpg';
            const croppedFile = new File([blob], cleanName, {
                type: 'image/jpeg',
                lastModified: Date.now()
            });

            const dt = new DataTransfer();
            dt.items.add(croppedFile);
            this.$refs.receiptInput.files = dt.files;

            if (this.receiptScanner.previewUrl) {
                URL.revokeObjectURL(this.receiptScanner.previewUrl);
            }
            this.receiptScanner.previewUrl = URL.createObjectURL(croppedFile);

            return croppedFile;
        },

        // Поворот изображения на -90 или +90 градусов в режиме обрезки
        rotateCropper(deg) {
            if (this.receiptScanner.cropperInstance) {
                this.receiptScanner.cropperInstance.rotate(deg);
            }
        },

        // Автопоиск светлого прямоугольника чека на фото (возвращает координаты в px)
        async detectReceiptBox(img) {
            const sampleMax = 400;
            const scale = Math.min(1, sampleMax / Math.max(img.naturalWidth, img.naturalHeight));
            const sw = Math.max(1, Math.round(img.naturalWidth * scale));
            const sh = Math.max(1, Math.round(img.naturalHeight * scale));

            const sampleCanvas = document.createElement('canvas');
            sampleCanvas.width = sw;
            sampleCanvas.height = sh;
            const sctx = sampleCanvas.getContext('2d');
            sctx.drawImage(img, 0, 0, sw, sh);

            const pixels = sctx.getImageData(0, 0, sw, sh).data;

            let sumLum = 0;
            const totalPixels = sw * sh;
            for (let i = 0; i < pixels.length; i += 4) {
                sumLum += 0.299 * pixels[i] + 0.587 * pixels[i + 1] + 0.114 * pixels[i + 2];
            }
            const avgLum = sumLum / totalPixels;
            const threshold = Math.min(230, Math.max(135, avgLum + 22));

            let minX = sw, minY = sh, maxX = 0, maxY = 0, brightCount = 0;

            for (let y = 0; y < sh; y++) {
                for (let x = 0; x < sw; x++) {
                    const idx = (y * sw + x) * 4;
                    const r = pixels[idx];
                    const g = pixels[idx + 1];
                    const b = pixels[idx + 2];
                    const lum = 0.299 * r + 0.587 * g + 0.114 * b;
                    const saturation = Math.max(r, g, b) - Math.min(r, g, b);

                    if (lum >= threshold && saturation < 45) {
                        brightCount++;
                        if (x < minX) minX = x;
                        if (x > maxX) maxX = x;
                        if (y < minY) minY = y;
                        if (y > maxY) maxY = y;
                    }
                }
            }

            const areaRatio = brightCount / totalPixels;
            if (areaRatio < 0.08 || areaRatio > 0.88 || maxX <= minX || maxY <= minY) {
                return null;
            }

            const padX = Math.round((maxX - minX) * 0.03);
            const padY = Math.round((maxY - minY) * 0.03);

            const x = Math.max(0, Math.round((minX - padX) / scale));
            const y = Math.max(0, Math.round((minY - padY) / scale));
            const width = Math.min(img.naturalWidth - x, Math.round((maxX - minX + padX * 2) / scale));
            const height = Math.min(img.naturalHeight - y, Math.round((maxY - minY + padY * 2) / scale));

            return { x, y, width, height };
        },

        // Повышение контраста и очистка серого фона термобумаги специально для Tesseract
        async prepareImageForOcr(file) {
            return new Promise((resolve) => {
                const img = new Image();
                const objectUrl = URL.createObjectURL(file);

                img.onload = () => {
                    URL.revokeObjectURL(objectUrl);

                    const targetWidth = Math.min(2200, Math.max(1400, img.width));
                    const scale = targetWidth / img.width;
                    const w = Math.round(img.width * scale);
                    const h = Math.round(img.height * scale);

                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');

                    ctx.filter = 'grayscale(100%) contrast(165%) brightness(108%)';
                    ctx.drawImage(img, 0, 0, w, h);

                    const imgData = ctx.getImageData(0, 0, w, h);
                    const d = imgData.data;
                    for (let i = 0; i < d.length; i += 4) {
                        const v = d[i];
                        const out = v > 175 ? 255 : Math.max(0, v - 25);
                        d[i] = out;
                        d[i + 1] = out;
                        d[i + 2] = out;
                    }
                    ctx.putImageData(imgData, 0, 0);

                    canvas.toBlob((blob) => {
                        resolve(blob || file);
                    }, 'image/png');
                };

                img.onerror = () => {
                    URL.revokeObjectURL(objectUrl);
                    resolve(file);
                };

                img.src = objectUrl;
            });
        },

        // 1. При выборе файла сразу открываем окно поворота и обрезки ДО запуска OCR
        async handleReceiptFile(event) {
            const file = event.target.files?.[0];
            if (!file) return;

            this.destroyCropper();
            if (this.receiptScanner.previewUrl) {
                URL.revokeObjectURL(this.receiptScanner.previewUrl);
            }

            const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
            this.receiptScanner.isPdf = isPdf;
            this.receiptScanner.originalFile = isPdf ? null : file;
            this.receiptScanner.previewUrl = isPdf ? null : URL.createObjectURL(file);
            this.receiptScanner.rawText = '';

            if (isPdf) {
                this.receiptScanner.status = 'PDF-чек прикреплен (распознавание работает для фото)';
                return;
            }

            if (typeof Cropper === 'undefined') {
                await this.runOcrOnFile(file);
                return;
            }

            this.receiptScanner.status = '';
            this.openManualCrop(true);
        },

        // Открытие редактора поворота и обрезки (с автовыделением границ чека при первом открытии)
        openManualCrop(autoDetect = false) {
            if (!this.receiptScanner.originalFile || typeof Cropper === 'undefined') return;

            this.destroyCropper();
            if (this.receiptScanner.previewUrl) {
                URL.revokeObjectURL(this.receiptScanner.previewUrl);
            }
            this.receiptScanner.previewUrl = URL.createObjectURL(this.receiptScanner.originalFile);
            this.receiptScanner.cropping = true;

            this.$nextTick(() => {
                const imgEl = this.$refs.cropperImage;
                if (!imgEl) return;

                const self = this;
                this.receiptScanner.cropperInstance = new Cropper(imgEl, {
                    viewMode: 1,
                    dragMode: 'move',
                    autoCropArea: 0.85,
                    responsive: true,
                    background: false,
                    guides: true,
                    center: true,
                    highlight: false,
                    cropBoxMovable: true,
                    cropBoxResizable: true,
                    toggleDragModeOnDblclick: false,
                    async ready() {
                        if (autoDetect) {
                            const box = await self.detectReceiptBox(imgEl);
                            if (box && self.receiptScanner.cropperInstance) {
                                self.receiptScanner.cropperInstance.setData(box);
                            }
                        }
                    }
                });
            });
        },

        // Отмена обрезки: если еще не распознавали — просто распознаем исходный файл как есть
        async cancelManualCrop() {
            const hadScannedBefore = Boolean(this.receiptScanner.status);
            const currentInputFile = this.$refs.receiptInput?.files?.[0] || this.receiptScanner.originalFile;
            this.destroyCropper();

            if (currentInputFile) {
                if (this.receiptScanner.previewUrl) {
                    URL.revokeObjectURL(this.receiptScanner.previewUrl);
                }
                this.receiptScanner.previewUrl = URL.createObjectURL(currentInputFile);

                if (!hadScannedBefore) {
                    await this.runOcrOnFile(currentInputFile);
                }
            }
        },

        // Применяем поворот + обрезку, подменяем файл для отправки и запускаем OCR
        applyManualCrop() {
            const cropper = this.receiptScanner.cropperInstance;
            if (!cropper) return;

            const canvas = cropper.getCroppedCanvas({
                maxWidth: 2200,
                maxHeight: 3500,
                fillColor: '#ffffff'
            });

            if (!canvas) {
                this.destroyCropper();
                return;
            }

            const baseName = this.receiptScanner.originalFile?.name || 'receipt.jpg';
            canvas.toBlob(async (blob) => {
                this.destroyCropper();
                if (!blob) return;

                const croppedFile = this.replaceReceiptInputFile(blob, baseName);
                if (croppedFile) {
                    await this.runOcrOnFile(croppedFile);
                }
            }, 'image/jpeg', 0.92);
        },

        async runOcrOnFile(file) {
            if (typeof Tesseract === 'undefined') {
                this.receiptScanner.scanning = false;
                this.receiptScanner.status = 'Чек прикреплен (модуль OCR не загрузился, введите данные вручную)';
                return;
            }

            this.receiptScanner.scanning = true;
            this.receiptScanner.progress = 8;
            this.receiptScanner.status = 'Распознаем текст чека...';

            try {
                const ocrReadyImage = await this.prepareImageForOcr(file);
                const result = await Tesseract.recognize(ocrReadyImage, 'rus+eng', {
                    logger: (m) => {
                        if (m.status === 'recognizing text' && typeof m.progress === 'number') {
                            this.receiptScanner.progress = Math.max(10, Math.round(m.progress * 100));
                        }
                    }
                });

                const text = result?.data?.text || '';
                this.receiptScanner.rawText = text;
                const parsed = this.parseReceiptText(text);

                const filled = [];
                if (parsed.amount && this.$refs.newTxAmount) {
                    this.$refs.newTxAmount.value = parsed.amount;
                    filled.push('сумма: ' + parsed.amount);
                }
                if (parsed.date && this.$refs.newTxDate) {
                    this.$refs.newTxDate.value = parsed.date;
                    this.$refs.newTxDate.dispatchEvent(new Event('input'));
                    filled.push('дата: ' + parsed.date);
                }
                if (parsed.merchant && this.$refs.newTxDescription) {
                    this.$refs.newTxDescription.value = parsed.merchant;
                    filled.push('магазин');
                }

                const guessedCategoryId = this.guessCategoryId(text);
                if (guessedCategoryId && this.$refs.newTxCategory) {
                    this.$refs.newTxCategory.value = guessedCategoryId;
                    const selectedOption = this.$refs.newTxCategory.options[this.$refs.newTxCategory.selectedIndex];
                    const catName = selectedOption ? selectedOption.text.replace(/\s*\(.*\)\s*$/, '').trim() : '';
                    if (catName) {
                        filled.push('категория: ' + catName);
                    }
                }

                this.receiptScanner.status = filled.length > 0
                    ? 'Распознано (' + filled.join(', ') + ')'
                    : 'Чек прикреплен. Проверьте или поправьте обрезку вручную.';
            } catch (err) {
                console.error(err);
                this.receiptScanner.status = 'Не удалось распознать текст, чек прикреплен как файл.';
            } finally {
                this.receiptScanner.scanning = false;
            }
        },

        parseReceiptText(text) {
            const lines = String(text || '')
                .split(/\r?\n/)
                .map(l => l.trim())
                .filter(Boolean);

            // Строгий поиск суммы с точкой или запятой (не путаем индексы и номера отделений с ценой)
            const extractStrictAmount = (line) => {
                const cleaned = line
                    .replace(/(\d)[оОoO]/g, '$10')
                    .replace(/[оОoO](\d)/g, '0$1')
                    .replace(/([.,])[оОoO]{2}\b/g, '$100');

                const matches = [...cleaned.matchAll(/(?:^|[^\d.])(\d{1,7}(?:\s?\d{3})*)[.,](\d{2})(?!\d)/g)];
                let best = null;
                for (const m of matches) {
                    const intPart = m[1].replace(/\s+/g, '');
                    const fracPart = m[2];
                    const val = parseFloat(`${intPart}.${fracPart}`);
                    if (Number.isFinite(val) && val > 0 && val < 10000000) {
                        if (!best || val > parseFloat(best)) {
                            best = val.toFixed(2);
                        }
                    }
                }
                return best;
            };

            // 1. Поиск итоговой суммы (идем снизу вверх, так как ИТОГ всегда в нижней половине чека)
            let amount = null;
            const totalKeywordRegex = /(?:итого\s*к\s*оплате|к\s*оплате|итог[о]?|всего|наличными|безналичными|total|sum)/i;

            for (let i = lines.length - 1; i >= 0; i--) {
                if (totalKeywordRegex.test(lines[i])) {
                    const afterKeyword = lines[i].replace(totalKeywordRegex, '');
                    const foundSameLine = extractStrictAmount(afterKeyword);
                    if (foundSameLine) {
                        amount = foundSameLine;
                        break;
                    }
                    if (i + 1 < lines.length) {
                        const foundNextLine = extractStrictAmount(lines[i + 1]);
                        if (foundNextLine) {
                            amount = foundNextLine;
                            break;
                        }
                    }
                }
            }

            // Фолбэк: берем максимальную сумму с копейками, исключая верхние 3 строки шапки (индекс, касса)
            if (!amount) {
                let maxVal = 0;
                const bodyLines = lines.length > 4 ? lines.slice(3) : lines;
                for (const line of bodyLines) {
                    // Пропускаем строки с техническими реквизитами ФНС
                    if (/(?:индекс|касса|ккт|фн|фд|фп|инн|квитанция|лицевой)/i.test(line)) {
                        continue;
                    }
                    const candidate = extractStrictAmount(line);
                    if (candidate && parseFloat(candidate) > maxVal) {
                        maxVal = parseFloat(candidate);
                    }
                }
                if (maxVal > 0) {
                    amount = maxVal.toFixed(2);
                }
            }

            // 2. Поиск даты (ДД.ММ.ГГГГ или ДД.ММ.ГГ)
            let date = null;
            const todayStr = new Date().toISOString().split('T')[0];
            const dateMatch = text.match(/(?:^|[^\d])(\d{2})[./-](\d{2})[./-](20\d{2}|\d{2})(?:[^\d]|$)/);
            if (dateMatch) {
                const day = dateMatch[1];
                const month = dateMatch[2];
                let year = dateMatch[3];
                if (year.length === 2) year = '20' + year;

                const dNum = Number(day);
                const mNum = Number(month);
                if (dNum >= 1 && dNum <= 31 && mNum >= 1 && mNum <= 12) {
                    const candidate = `${year}-${month}-${day}`;
                    if (candidate <= todayStr) {
                        date = candidate;
                    }
                }
            }

            // 3. Поиск названия магазина / организации
            let merchant = '';
            const skipWords = /(?:кассовый|чек|инн|ккт|фн|фд|фп|смена|приход|дата|время|сумма|итого|ндс|добро\s*пожаловать)/i;
            for (const line of lines.slice(0, 6)) {
                const cleaned = line.replace(/[^a-zA-Zа-яА-ЯёЁ0-9\s"«».-]/g, '').trim();
                if (cleaned.length >= 3 && !/^\d+$/.test(cleaned) && !skipWords.test(cleaned)) {
                    merchant = cleaned.slice(0, 80);
                    break;
                }
            }

            return { amount, date, merchant };
        },

        guessCategoryId(text) {
            const select = this.$refs.newTxCategory;
            if (!select) return null;

            const normalizedText = String(text || '')
                .toLowerCase()
                .replace(/ё/g, 'е');

            if (!normalizedText.trim()) return null;

            const options = [...select.options]
                .filter(opt => opt.value && opt.text.includes('(Расход)'))
                .map(opt => ({
                    id: opt.value,
                    name: opt.text.replace(/\s*\(Расход\)\s*$/i, '').trim().toLowerCase().replace(/ё/g, 'е')
                }));

            if (options.length === 0) return null;

            const specialChars = new RegExp('[.*+?^${}()|[\\]\\\\]', 'g');
            const escapeRegex = (str) => str.replace(specialChars, '\\$&');

            let bestOption = null;
            let bestScore = 0;

            for (const rule of RECEIPT_CATEGORY_RULES) {
                let matchedOpt = null;
                for (const catKw of rule.categoryKeywords) {
                    matchedOpt = options.find(opt => opt.name.includes(catKw));
                    if (matchedOpt) break;
                }
                if (!matchedOpt) continue;

                let score = 0;
                for (const kw of rule.receiptKeywords) {
                    const escaped = escapeRegex(kw);
                    const wordStartRegex = new RegExp('(?:^|[^a-zа-я0-9])' + escaped, 'i');
                    if (wordStartRegex.test(normalizedText)) {
                        score += kw.includes(' ') ? 6 : 1;
                    }
                }

                if (score > bestScore) {
                    bestScore = score;
                    bestOption = matchedOpt;
                }
            }

            if (!bestOption) {
                bestOption = options.find(opt => {
                    if (opt.name.length < 3) return false;
                    const escaped = escapeRegex(opt.name);
                    return new RegExp('(?:^|[^a-zа-я0-9])' + escaped, 'i').test(normalizedText);
                }) || null;
            }

            return bestOption ? bestOption.id : null;
        }


    };
}