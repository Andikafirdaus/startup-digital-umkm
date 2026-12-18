<script>
    window.checkoutUmkm = (initialMethod, initialGroups) => ({
        method: initialMethod,
        groups: initialGroups,
        busy: false,
        submitting: false,
        requestVersion: 0,
        locationStatus: 'Cari alamat atau tentukan titik pengiriman untuk menghitung ongkir.',
        init() {
            window.addEventListener('pageshow', (event) => {
                if (event.persisted) {
                    this.submitting = false;
                }
            });
        },
        get ready() {
            return this.groups.every(group => group.id) && (this.method === 'pickup' || (!this.busy && this.groups.every(group => group.valid)));
        },
        get total() {
            return this.groups.reduce((sum, group) => sum + group.subtotal + (this.method === 'pickup' ? 0 : group.cost), 0);
        },
        async setMethod(method) {
            this.method = method;
            if (method === 'pickup') {
                this.requestVersion++;
                this.busy = false;
            } else {
                await this.calculateDistance();
            }
        },
        invalidateLocation() {
            this.requestVersion++;
            this.busy = false;
            this.groups.forEach(group => { group.valid = false; group.cost = 0; });
            document.getElementById('delivery_latitude').value = '';
            document.getElementById('delivery_longitude').value = '';
            this.locationStatus = 'Alamat berubah. Cari alamat atau tentukan kembali titik pengiriman.';
        },
        async calculateDistance() {
            const lat = document.getElementById('delivery_latitude').value;
            const lng = document.getElementById('delivery_longitude').value;
            const version = ++this.requestVersion;
            this.groups.forEach(group => { group.valid = false; group.cost = 0; group.message = 'Ongkir belum dihitung.'; });
            if (this.method === 'pickup' || lat === '' || lng === '') {
                this.busy = false;
                return;
            }
            this.busy = true;
            this.locationStatus = 'Menghitung ongkir dari setiap UMKM...';
            await Promise.all(this.groups.map(async group => {
                if (!group.id) { group.message = 'Produk belum memiliki UMKM. Periksa keranjang.'; return; }
                try {
                    const response = await fetch('{{ route('api.delivery.distance') }}', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                        body: JSON.stringify({latitude: Number(lat), longitude: Number(lng), umkm_id: group.id})
                    });
                    const data = await response.json();
                    if (version !== this.requestVersion) return;
                    if (!response.ok) throw new Error(data.message || 'Ongkir belum dapat dihitung.');
                    if (!data.zone) {
                        group.message = 'Tujuan di luar zona layanan UMKM ' + group.name + ' (' + data.distance_km + ' km).';
                        return;
                    }
                    group.cost = Number(data.zone.shipping_cost);
                    group.valid = true;
                    group.message = 'Jarak ' + data.distance_km + ' km · ' + data.zone.name;
                } catch (error) {
                    if (version === this.requestVersion) group.message = 'UMKM ' + group.name + ': ' + error.message;
                }
            }));
            if (version !== this.requestVersion) return;
            this.busy = false;
            this.locationStatus = this.ready ? 'Ongkir semua UMKM sudah dihitung.' : 'Ada pengiriman yang belum tersedia. Periksa peringatan di ringkasan atau pilih ambil sendiri.';
        },
        formatRupiah(value) { return 'Rp' + Number(value).toLocaleString('id-ID'); }
    });
</script>
