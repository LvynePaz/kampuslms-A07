<x-layout title="Daftar Mata Kuliah">

    <style>
        .course-filter-bar {
            display: flex;
            gap: 0.75rem;
            margin-bottom: 1.25rem;
            flex-wrap: wrap;
        }

        .course-filter-bar input,
        .course-filter-bar select {
            min-height: 42px;
            padding: 9px 13px;
            border: 1px solid rgba(45, 74, 62, 0.2);
            border-radius: 9px;
            font-size: 0.9rem;
            font-family: inherit;
        }

        .course-filter-bar input {
            flex: 1 1 220px;
            min-width: 220px;
            background: #fbfcfa;
        }

        .course-filter-bar select {
            flex: 0 1 180px;
            min-width: 150px;
            background: #eef5f1;
            color: #2d4a3e;
            font-weight: 600;
        }

        .course-filter-bar select:focus {
            outline: none;
            border-color: #416454;
            box-shadow: 0 0 0 3px rgba(65, 100, 84, 0.16);
        }

        .course-status-control {
            position: relative;
            flex: 0 1 180px;
            min-width: 150px;
        }

        .course-status-control.is-enhanced .course-status-native {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .course-status-trigger[hidden],
        .course-status-menu[hidden] {
            display: none;
        }

        .course-filter-bar .course-status-trigger {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            width: 100%;
            min-height: 42px;
            padding: 0 13px;
            border: 1px solid rgba(45, 74, 62, 0.2);
            border-radius: 9px;
            background: #eef5f1;
            color: #2d4a3e;
            font: inherit;
            font-size: 0.9rem;
            font-weight: 600;
            text-align: left;
        }

        .course-filter-bar .course-status-trigger:hover,
        .course-filter-bar .course-status-trigger[aria-expanded="true"] {
            border-color: #416454;
            background: #e5eee8;
        }

        .course-status-trigger:focus-visible,
        .course-status-menu button:focus-visible {
            outline: 3px solid rgba(65, 100, 84, 0.25);
            outline-offset: 2px;
        }

        .course-status-menu {
            position: absolute;
            z-index: 120;
            top: calc(100% + 0.35rem);
            left: 0;
            display: grid;
            width: max-content;
            min-width: 100%;
            max-width: calc(100vw - 2rem);
            padding: 0.3rem;
            border: 1px solid rgba(45, 74, 62, 0.14);
            border-radius: 10px;
            background: #ffffff;
            box-shadow: 0 10px 24px rgba(35, 62, 49, 0.16);
        }

        .course-filter-bar .course-status-menu button {
            width: 100%;
            min-height: 38px;
            padding: 0.5rem 0.75rem;
            border: 0;
            border-radius: 7px;
            background: transparent;
            color: #2d4a3e;
            font: inherit;
            font-size: 0.86rem;
            font-weight: 500;
            text-align: left;
            white-space: nowrap;
        }

        .course-filter-bar .course-status-menu button:hover,
        .course-filter-bar .course-status-menu button[aria-selected="true"] {
            background: #e8f1ec;
            color: #1f352c;
        }

        .course-filter-bar .course-status-menu button[aria-selected="true"] {
            font-weight: 700;
        }

        .course-filter-bar option {
            background: #eef5f1;
            color: #2d4a3e;
        }

        .course-filter-bar option:checked {
            background: #2d4a3e;
            color: #ffffff;
        }

        .course-filter-bar button {
            min-height: 42px;
            padding: 9px 18px;
            border: 0;
            border-radius: 9px;
            background: #2d4a3e;
            color: #ffffff;
            font-family: inherit;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
        }

        .course-filter-bar a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 0 14px;
            border: 1px solid rgba(45, 74, 62, 0.15);
            border-radius: 9px;
            background: #eef5f1;
            color: #2d4a3e;
            font-size: 0.9rem;
            text-decoration: none;
        }

        @media (max-width: 640px) {
            .course-filter-bar {
                display: grid;
                grid-template-columns: minmax(0, 1fr) 122px 60px;
                gap: 0.45rem;
            }

            .course-filter-bar input,
            .course-filter-bar select,
            .course-filter-bar button,
            .course-filter-bar a {
                width: 100%;
                min-width: 0;
                min-height: 42px;
                padding: 0 0.6rem;
                font-size: 0.78rem;
            }

            .course-filter-bar input {
                text-align: left;
            }

            .course-filter-bar select {
                flex: initial;
                text-align: left;
            }

            .course-status-control {
                width: 100%;
                min-width: 0;
                flex: initial;
            }

            .course-filter-bar .course-status-trigger {
                min-height: 42px;
                padding: 0 0.6rem;
                font-size: 0.78rem;
            }

            .course-filter-bar .course-status-menu button {
                min-height: 38px;
                padding: 0.5rem 0.65rem;
                font-size: 0.8rem;
            }

            .course-filter-bar button {
                padding: 0 0.35rem;
                text-align: center;
                white-space: nowrap;
            }

            .course-filter-bar a {
                grid-column: 1 / -1;
            }
        }

        @media (max-width: 380px) {
            .course-filter-bar {
                grid-template-columns: minmax(0, 1fr) 108px 56px;
            }
        }
    </style>

    <div class="page-header">
        <div class="header-title-area">
            <h1>Daftar Mata Kuliah</h1>
            @if ($userRole === 'admin')
                <p>Kelola kurikulum, penugasan dosen, dan pendaftaran mahasiswa pada semester berjalan</p>
            @elseif ($userRole === 'dosen')
                <p>Daftar mata kuliah yang Anda ampu pada semester berjalan</p>
            @elseif ($userRole === 'mahasiswa')
                <p>Daftar mata kuliah yang Anda ikuti pada semester berjalan</p>
            @else
                <p>Kelola kurikulum dan mata kuliah aktif pada semester berjalan</p>
            @endif
        </div>

        @if ($userRole === 'admin')
        <a href="{{ route($routePrefix . 'courses.create') }}" class="btn-add">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
            </svg>
            <span>Tambah Mata Kuliah</span>
        </a>
        @endif
    </div>

    {{-- Form pencarian & filter status — state disimpan di query string, bukan session --}}
    @php
        $courseStatusOptions = [
            '' => 'Semua Status',
            'draft' => 'Draf',
            'active' => 'Aktif',
            'archived' => 'Diarsipkan',
        ];
        $selectedCourseStatus = (string) request('status', '');
        $selectedCourseStatusLabel = $courseStatusOptions[$selectedCourseStatus] ?? $courseStatusOptions[''];
    @endphp

    <form method="GET" action="{{ route($routePrefix . 'courses.index') }}" class="filter-bar course-filter-bar">
        <input
            type="text"
            name="q"
            value="{{ request('q') }}"
            placeholder="Cari kode atau nama mata kuliah…"
        >
        <div class="course-status-control" data-course-status>
            <select class="course-status-native" name="status" aria-label="Filter berdasarkan status">
                @foreach ($courseStatusOptions as $statusValue => $statusLabel)
                    <option value="{{ $statusValue }}" @selected($selectedCourseStatus === $statusValue)>{{ $statusLabel }}</option>
                @endforeach
            </select>
            <button
                type="button"
                class="course-status-trigger"
                aria-haspopup="listbox"
                aria-expanded="false"
                aria-controls="course-status-options"
                hidden
            >
                <span data-course-status-label>{{ $selectedCourseStatusLabel }}</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
            </button>
            <div class="course-status-menu" id="course-status-options" role="listbox" aria-label="Status mata kuliah" hidden>
                @foreach ($courseStatusOptions as $statusValue => $statusLabel)
                    <button
                        type="button"
                        role="option"
                        data-value="{{ $statusValue }}"
                        aria-selected="{{ $selectedCourseStatus === $statusValue ? 'true' : 'false' }}"
                    >{{ $statusLabel }}</button>
                @endforeach
            </div>
        </div>
        <button type="submit">Cari</button>
        @if (request('q') || request('status'))
            <a href="{{ route($routePrefix . 'courses.index') }}">Reset</a>
        @endif
    </form>

    <script>
        document.querySelectorAll('[data-course-status]').forEach((control) => {
            const select = control.querySelector('.course-status-native');
            const trigger = control.querySelector('.course-status-trigger');
            const label = control.querySelector('[data-course-status-label]');
            const menu = control.querySelector('.course-status-menu');
            const options = Array.from(menu.querySelectorAll('[role="option"]'));

            control.classList.add('is-enhanced');
            trigger.hidden = false;
            select.setAttribute('aria-hidden', 'true');
            select.tabIndex = -1;

            const closeMenu = (returnFocus = false) => {
                menu.hidden = true;
                trigger.setAttribute('aria-expanded', 'false');
                if (returnFocus) {
                    trigger.focus();
                }
            };

            const openMenu = (focusSelected = false) => {
                menu.hidden = false;
                trigger.setAttribute('aria-expanded', 'true');
                if (focusSelected) {
                    const selected = options.find((option) => option.getAttribute('aria-selected') === 'true');
                    (selected || options[0])?.focus();
                }
            };

            trigger.addEventListener('click', () => {
                if (menu.hidden) {
                    openMenu(true);
                } else {
                    closeMenu();
                }
            });

            trigger.addEventListener('keydown', (event) => {
                if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(event.key)) {
                    event.preventDefault();
                    openMenu(true);
                } else if (event.key === 'Escape') {
                    closeMenu();
                }
            });

            options.forEach((option, index) => {
                option.addEventListener('click', () => {
                    select.value = option.dataset.value;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    label.textContent = option.textContent.trim();
                    options.forEach((item) => item.setAttribute('aria-selected', String(item === option)));
                    closeMenu(true);
                });

                option.addEventListener('keydown', (event) => {
                    if (event.key === 'ArrowDown') {
                        event.preventDefault();
                        options[(index + 1) % options.length].focus();
                    } else if (event.key === 'ArrowUp') {
                        event.preventDefault();
                        options[(index - 1 + options.length) % options.length].focus();
                    } else if (event.key === 'Home') {
                        event.preventDefault();
                        options[0].focus();
                    } else if (event.key === 'End') {
                        event.preventDefault();
                        options[options.length - 1].focus();
                    } else if (event.key === 'Escape') {
                        event.preventDefault();
                        closeMenu(true);
                    }
                });
            });

            control.addEventListener('focusout', () => {
                window.requestAnimationFrame(() => {
                    if (!control.contains(document.activeElement)) {
                        closeMenu();
                    }
                });
            });

            document.addEventListener('click', (event) => {
                if (!control.contains(event.target)) {
                    closeMenu();
                }
            });
        });
    </script>

    <div class="table-card">
        <table class="{{ $courses->isEmpty() ? 'is-empty' : '' }}">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Mata Kuliah</th>
                    <th>SKS</th>
                    <th>Mahasiswa</th>
                    <th>Tugas</th>
                    <th>Status</th>
                    <th>Dosen Pengampu</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($courses as $course)
                    <tr>
                        <td>
                            <span class="code-tag">{{ $course->code }}</span>
                        </td>

                        <td>
                            <a href="{{ route($routePrefix . 'courses.show', $course) }}" class="link-name">
                                {{ $course->name }}
                            </a>
                        </td>

                        <td>
                            <span class="badge-sks">{{ $course->sks }} SKS</span>
                        </td>

                        <td>{{ $course->students_count }}</td>
                        <td>{{ $course->assignments_count }}</td>

                        <td>
                            @php
                                $statusClass = match($course->status) {
                                    'active'   => 'background:#d1fae5; color:#065f46;',
                                    'draft'    => 'background:#fef3c7; color:#92400e;',
                                    'archived' => 'background:#f3f4f6; color:#6b7280;',
                                    default    => '',
                                };
                                $courseStatusLabel = match($course->status) {
                                    'active'   => 'Aktif',
                                    'draft'    => 'Draf',
                                    'archived' => 'Diarsipkan',
                                    default    => ucfirst($course->status),
                                };
                            @endphp
                            <span style="display: inline-block; white-space: nowrap; padding: 3px 10px; border-radius: 20px; font-size: 0.78rem; font-weight: 600; {{ $statusClass }}">
                                {{ $courseStatusLabel }}
                            </span>
                        </td>

                        <td style="color: #495e52;">
                            {{ $course->lecturer?->name ?? '-' }}
                        </td>

                        <td>
                            <div class="action-buttons">

                                <a href="{{ route($routePrefix . 'courses.show', $course) }}" class="btn-detail">
                                    Lihat
                                </a>

                                @if ($userRole === 'admin')
                                <a href="{{ route($routePrefix . 'courses.edit', $course) }}" class="btn-edit">
                                    Edit
                                </a>

                                <form
                                    action="{{ route($routePrefix . 'courses.destroy', $course) }}"
                                    method="POST"
                                    onsubmit="return confirm('Apakah kamu yakin ingin menghapus mata kuliah ini?')"
                                    style="display: inline;"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn-delete">
                                        Hapus
                                    </button>
                                </form>
                                @endif

                            </div>
                        </td>
                    </tr>

                @empty
                    <tr>
                        <td colspan="8" class="empty-state">
                            @if (request('q') || request('status'))
                                Tidak ada mata kuliah yang cocok dengan pencarian.
                                <a href="{{ route($routePrefix . 'courses.index') }}" style="color:#2d4a3e;">Reset filter</a>
                            @elseif ($userRole === 'mahasiswa')
                                Anda belum terdaftar di mata kuliah manapun. Silakan hubungi Admin untuk pendaftaran kelas.
                            @elseif ($userRole === 'dosen')
                                Anda belum ditugaskan mengampu mata kuliah manapun.
                            @else
                                Belum ada mata kuliah terdaftar. Silakan tambahkan mata kuliah baru.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Pagination bawaan Laravel — query string dibawa otomatis via ->withQueryString() --}}
        <div class="pagination-wrapper">
            {{ $courses->links() }}
        </div>
    </div>

</x-layout>
