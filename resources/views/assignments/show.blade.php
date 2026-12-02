<x-layout title="Detail Tugas">

    <style>
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #4a6354;
            text-decoration: none;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
            font-weight: 600;
            transition: all 0.2s;
        }
        .back-link:hover {
            color: #1a2f25;
            transform: translateX(-2px);
        }

        .assignment-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 4px 20px -2px rgba(35, 62, 49, 0.05), 0 2px 6px -1px rgba(35, 62, 49, 0.02);
            border: 1px solid rgba(45, 74, 62, 0.08);
            overflow: hidden;
        }

        .assignment-header {
            position: relative;
            background: linear-gradient(135deg, #1b3528 0%, #244837 50%, #2f5d47 100%);
            color: #ffffff;
            padding: 2.25rem 2.5rem;
        }

        .course-badge {
            display: inline-block;
            background: rgba(232, 241, 236, 0.18);
            color: #dbebe2;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 0.85rem;
            border: 1px solid rgba(255, 255, 255, 0.18);
        }

        .assignment-header h1 {
            font-size: 1.85rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            letter-spacing: -0.3px;
        }

        .assignment-body {
            padding: 2.25rem 2.5rem;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .info-item {
            background: #f7f9f7;
            border: 1px solid rgba(45, 74, 62, 0.08);
            border-radius: 12px;
            padding: 1.15rem 1.25rem;
        }

        .info-item .label {
            font-size: 0.76rem;
            color: #647a6e;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .info-item .value {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1a2f25;
        }

        .section-title {
            font-size: 0.82rem;
            font-weight: 700;
            color: #4a6354;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin-bottom: 0.75rem;
        }

        .instruction-box {
            font-size: 0.98rem;
            color: #21332a;
            line-height: 1.7;
            background: #f7f9f7;
            padding: 1.25rem 1.5rem;
            border-radius: 12px;
            border: 1px solid rgba(45, 74, 62, 0.08);
            white-space: pre-line;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: capitalize;
        }
        .status-published {
            background: #e8f5e9;
            color: #2e7d32;
        }
        .status-draft {
            background: #fff8e1;
            color: #f57f17;
        }

        @media (max-width: 640px) {
            .back-link {
                font-size: 0.82rem;
                margin-bottom: 0.9rem;
            }
            .assignment-card {
                border-radius: 14px;
            }
            .assignment-header {
                padding: 1.2rem 1rem;
            }
            .course-badge {
                font-size: 0.7rem;
                padding: 3px 9px;
                margin-bottom: 0.6rem;
            }
            .assignment-header h1 {
                font-size: 1.18rem;
                line-height: 1.3;
            }
            .assignment-body {
                padding: 1.1rem 1rem;
            }
            .info-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.65rem;
                margin-bottom: 1.25rem;
            }
            .info-item {
                padding: 0.75rem 0.8rem;
            }
            .info-item .label {
                font-size: 0.66rem;
            }
            .info-item .value {
                font-size: 0.86rem;
            }
            .instruction-box {
                font-size: 0.85rem;
                padding: 0.85rem 1rem;
                line-height: 1.55;
            }
        }
    </style>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 0.75rem;">
        <a href="{{ route(auth()->user()->role . '.courses.show', $course) }}" class="back-link" style="margin-bottom: 0;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 19l-7-7 7-7"/></svg>
            <span>Kembali</span>
        </a>

        @can('update', $assignment)
            @if (auth()->user()->role === 'dosen')
                <div style="display: flex; gap: 8px; align-items: center;">
                    <a href="{{ route('dosen.assignments.submissions', $assignment) }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 8px; font-size: 0.85rem; font-weight: 600; text-decoration: none; background: #eef5f1; color: #2d4a3e; border: 1px solid rgba(45, 74, 62, 0.2);">
                        Lihat Pengumpulan
                    </a>
                    <a href="{{ route('dosen.assignments.edit', $assignment) }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 8px; font-size: 0.85rem; font-weight: 600; text-decoration: none; background: #f7f9f2; color: #4b5e28; border: 1px solid rgba(75, 94, 40, 0.2);">
                         Edit Tugas
                    </a>
                    <form action="{{ route('dosen.assignments.destroy', $assignment) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus tugas ini?')" style="display: inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 8px; font-size: 0.85rem; font-weight: 600; cursor: pointer; background: #fdf2f2; color: #991b1b; border: 1px solid #fecaca; font-family: inherit;">
                             Hapus Tugas
                        </button>
                    </form>
                </div>
            @endif
        @endcan
    </div>

    <div class="assignment-card">
        <div class="assignment-header">
            <div class="course-badge">{{ $course->code }} — {{ $course->name }}</div>
            <h1>{{ $assignment->title }}</h1>
        </div>

        <div class="assignment-body">
            <div class="info-grid">
                <div class="info-item">
                    <div class="label">Batas Waktu (Tenggat)</div>
                    <div class="value">{{ $assignment->due_at ? $assignment->due_at->translatedFormat('d M Y, H:i') : '-' }}</div>
                </div>
                <div class="info-item">
                    <div class="label">Nilai Maksimal</div>
                    <div class="value">{{ $assignment->max_score }} Poin</div>
                </div>
                <div class="info-item">
                    <div class="label">Pengumpulan Terlambat</div>
                    <div class="value">{{ $assignment->allow_late ? 'Diizinkan' : 'Ditutup' }}</div>
                </div>
                <div class="info-item">
                    <div class="label">Status</div>
                    <div class="value">
                        <span class="status-badge status-{{ $assignment->status }}">
                            {{ $assignment->status }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="section-title">Instruksi Pengerjaan</div>
            <div class="instruction-box">{{ $assignment->instructions ?: 'Belum ada instruksi tambahan untuk tugas ini.' }}</div>

            {{-- Bagian Pengumpulan Tugas untuk Mahasiswa (BUILD Butir 3 & 4) --}}
            @if (auth()->user()->role === 'mahasiswa')
                @php
                    $mySubmission = $assignment->submissions()->where('user_id', auth()->id())->with('grade')->first();
                    $isPastDue = $assignment->due_at && now()->gt($assignment->due_at);
                    $canSubmit = ! $isPastDue || $assignment->allow_late;
                @endphp

                <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid rgba(45, 74, 62, 0.1);">
                    <div class="section-title">Pengumpulan Tugas Anda</div>

                    @if ($errors->any())
                        <div style="padding: 12px 16px; background: #fdf2f2; border: 1px solid #fecaca; color: #991b1b; border-radius: 8px; margin-bottom: 1rem; font-size: 0.9rem;">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    @if ($mySubmission)
                        <div style="background: #ffffff; border: 1px solid rgba(45, 74, 62, 0.15); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.25rem;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.75rem;">
                                <div>
                                    <div style="font-weight: 700; color: #1a2f25; font-size: 1rem; margin-bottom: 4px;">
                                        {{ $mySubmission->original_name }}
                                    </div>
                                    <div style="font-size: 0.82rem; color: #647a6e;">
                                        Dikumpulkan pada: {{ $mySubmission->submitted_at ? $mySubmission->submitted_at->translatedFormat('d M Y, H:i') : '-' }}
                                    </div>
                                </div>
                                <div>
                                    @if ($mySubmission->is_late)
                                        <span style="display: inline-block; padding: 4px 10px; background: #fee2e2; color: #991b1b; border-radius: 6px; font-size: 0.8rem; font-weight: 600;">
                                            Terlambat
                                        </span>
                                    @else
                                        <span style="display: inline-block; padding: 4px 10px; background: #dcfce7; color: #15803d; border-radius: 6px; font-size: 0.8rem; font-weight: 600;">
                                            Tepat Waktu
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if ($mySubmission->grade)
                                <div style="margin-top: 1.25rem; padding: 1.15rem 1.25rem; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.4rem;">
                                        <div style="font-weight: 700; color: #166534; font-size: 0.92rem;">
                                            Hasil Penilaian Dosen
                                        </div>
                                        <div style="font-size: 1.35rem; font-weight: 800; color: #15803d;">
                                            {{ $mySubmission->grade->score }} <span style="font-size: 0.85rem; font-weight: 500; color: #647a6e;">/ {{ $assignment->max_score }}</span>
                                        </div>
                                    </div>
                                    @if ($mySubmission->grade->feedback)
                                        <div style="font-size: 0.88rem; color: #1e3a29; background: #ffffff; padding: 9px 12px; border-radius: 8px; border: 1px solid rgba(22, 101, 52, 0.15); margin-top: 0.5rem;">
                                            <strong>Catatan Dosen:</strong> {{ $mySubmission->grade->feedback }}
                                        </div>
                                    @endif
                                    <div style="margin-top: 0.4rem; font-size: 0.78rem; color: #647a6e;">
                                        Dinilai pada: {{ $mySubmission->grade->graded_at?->translatedFormat('d M Y, H:i') ?? '-' }}
                                    </div>
                                </div>
                            @endif

                            @if ($mySubmission->file_path !== 'submissions/imported.txt' && $mySubmission->original_name !== 'imported_via_csv.txt')
                                <div style="margin-top: 1rem;">
                                    <a href="{{ route('submissions.download', $mySubmission) }}" style="display: inline-flex; align-items: center; padding: 8px 14px; background: #2f5d47; color: #ffffff; text-decoration: none; border-radius: 8px; font-size: 0.85rem; font-weight: 600;">
                                        Unduh Berkas Saya
                                    </a>
                                </div>
                            @else
                                <div style="margin-top: 0.75rem; font-size: 0.82rem; color: #647a6e;">
                                    Dicatat melalui impor nilai CSV (tanpa berkas unggahan).
                                </div>
                            @endif
                        </div>
                    @endif

                    @if ($canSubmit)
                        <form action="{{ route('submissions.store', $assignment) }}" method="POST" enctype="multipart/form-data" style="background: #f7f9f7; border: 1px solid rgba(45, 74, 62, 0.12); border-radius: 12px; padding: 1.5rem;">
                            @csrf
                            <label for="submission-file" style="display: block; font-size: 0.85rem; font-weight: 700; color: #1a2f25; margin-bottom: 6px;">
                                {{ $mySubmission ? 'Unggah Ulang Berkas Tugas (Menimpa Berkas Lama)' : 'Pilih Berkas Tugas (PDF, DOC, DOCX - Maks 5 MB)' }}
                            </label>
                            <input type="file" id="submission-file" name="file" required accept=".pdf,.doc,.docx" style="display: block; width: 100%; padding: 8px; border: 1px solid #c8d6ce; border-radius: 8px; background: #ffffff; margin-bottom: 1rem; font-size: 0.9rem;">

                            <button type="submit" style="padding: 9px 18px; background: #1b3528; color: #ffffff; border: none; border-radius: 8px; font-size: 0.9rem; font-weight: 600; cursor: pointer; font-family: inherit;">
                                {{ $mySubmission ? 'Perbarui Pengumpulan' : 'Kumpulkan Tugas' }}
                            </button>
                        </form>
                    @else
                        <div style="padding: 12px 16px; background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; border-radius: 8px; font-size: 0.9rem;">
                            Batas waktu pengumpulan tugas ini telah berakhir dan tidak menerima pengumpulan susulan.
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>

</x-layout>
