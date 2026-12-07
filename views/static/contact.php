<nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=home">Beranda</a></span>
    <span class="breadcrumb-item active">Kontak</span>
</nav>
<section class="mb-4">
    <div class="p-5 hero rounded-4 animate-in">
        <h1 class="display-6 mb-2">Kontak Kami</h1>
        <div class="text-muted">Badan Riset dan Inovasi Daerah (BRIDA) Provinsi Jawa Timur</div>
    </div>
</section>

<section class="mb-4">
    <div class="row g-3">
        <div class="col-md-5">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-info-circle me-1"></i> Informasi Kontak</div>
                <div class="card-body">
                    <div class="mb-2"><i class="bi bi-building me-1"></i> BRIDA Provinsi Jawa Timur</div>
                    <div class="mb-2"><i class="bi bi-geo-alt me-1"></i> Jl. Gayung Kebonsari No.56, Surabaya, Jawa Timur</div>
                    <div class="mb-2"><i class="bi bi-envelope me-1"></i> <a href="mailto:info@brida.jatim.go.id">info@brida.jatim.go.id</a></div>
                    <div class="mb-2"><i class="bi bi-telephone me-1"></i> (031) 829 0738 / (031) 829 0719</div>
                    <div class="mb-2"><i class="bi bi-globe me-1"></i> <a href="https://brida.jatimprov.go.id" target="_blank">https://brida.jatimprov.go.id</a></div>
                </div>
            </div>
        </div>
        <div class="col-md-7">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-chat-dots me-1"></i> Form Kontak</div>
                <div class="card-body">
                    <form method="post" action="index.php?route=contact">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Subjek</label>
                                <input type="text" name="subject" class="form-control" required>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Pesan</label>
                                <textarea name="message" class="form-control" rows="4" required></textarea>
                            </div>
                        </div>
                        <div class="mt-3">
                            <button class="btn btn-accent" type="submit"><i class="bi bi-send me-1"></i> Kirim Pesan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="mb-4">
    <div class="card">
        <div class="card-header"><i class="bi bi-geo-alt me-1"></i> Peta Lokasi BRIDA Jawa Timur</div>
        <div class="card-body">
            <div id="contact-map" style="height: 380px;"></div>
        </div>
    </div>
</section>