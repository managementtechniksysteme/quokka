<div class="q-row">
    <a class="stretched-link outline-none" href="{{ route('flow-meter-inspection-reports.show', $flowMeterInspectionReport) }}"></a>

    <span class="q-avatar">
        <svg class="icon-bs icon-20"><use href="{{ asset('svg/bootstrap-icons.svg') }}#patch-check"></use></svg>
    </span>

    <div class="q-row__main">
        <div class="q-row__title text-truncate">Anlage {{ $flowMeterInspectionReport->equipment_identifier }}, {{ $flowMeterInspectionReport->measuring_point }}</div>

        {{-- Desktop: status + project + sent/creation date + technician. --}}
        <div class="q-meta d-none d-md-flex">
            <span class="q-status q-status--{{ $flowMeterInspectionReport->status }}">{{ $flowMeterInspectionReport->status_label }}</span>

            @unless(isset($secondaryInformation) && $secondaryInformation == 'withoutProject')
                <span class="q-chip">
                    <svg class="icon-bs icon-12"><use href="{{ asset('svg/bootstrap-icons.svg') }}#clipboard"></use></svg>
                    <span class="text-truncate">{{ $flowMeterInspectionReport->project->name }}</span>
                </span>
            @endunless

            <span class="q-chip">
                @if($flowMeterInspectionReport->isNew() && $flowMeterInspectionReport->signatureRequest)
                    <svg class="icon-bs icon-12"><use href="{{ asset('svg/bootstrap-icons.svg') }}#send"></use></svg>
                    {{ $flowMeterInspectionReport->signatureRequest->created_at }}
                @else
                    <svg class="icon-bs icon-12"><use href="{{ asset('svg/bootstrap-icons.svg') }}#plus"></use></svg>
                    {{ $flowMeterInspectionReport->created_at }}
                @endif
            </span>

            <span class="q-chip">
                <svg class="icon-bs icon-12"><use href="{{ asset('svg/bootstrap-icons.svg') }}#person"></use></svg>
                <span class="text-truncate">{{ $flowMeterInspectionReport->employee->person->name }}</span>
            </span>
        </div>

        {{-- Mobile: project alone on its own truncated line, then status +
             date on a second line. Technician drops (no person chips). --}}
        <div class="d-md-none">
            @unless(isset($secondaryInformation) && $secondaryInformation == 'withoutProject')
                <div class="q-meta mb-1">
                    <span class="q-chip">
                        <svg class="icon-bs icon-12"><use href="{{ asset('svg/bootstrap-icons.svg') }}#clipboard"></use></svg>
                        <span class="text-truncate">{{ $flowMeterInspectionReport->project->name }}</span>
                    </span>
                </div>
            @endunless
            <div class="q-meta">
                <span class="q-status q-status--{{ $flowMeterInspectionReport->status }}">{{ $flowMeterInspectionReport->status_label }}</span>
                <span class="q-chip">
                    @if($flowMeterInspectionReport->isNew() && $flowMeterInspectionReport->signatureRequest)
                        <svg class="icon-bs icon-12"><use href="{{ asset('svg/bootstrap-icons.svg') }}#send"></use></svg>
                        {{ $flowMeterInspectionReport->signatureRequest->created_at }}
                    @else
                        <svg class="icon-bs icon-12"><use href="{{ asset('svg/bootstrap-icons.svg') }}#plus"></use></svg>
                        {{ $flowMeterInspectionReport->created_at }}
                    @endif
                </span>
            </div>
        </div>
    </div>

    {{-- kebab: same actions as before, lifted above the row's stretched-link --}}
    <div class="dropdown">
        <button class="q-kebab" type="button" id="flowMeterInspectionReportOverviewDropdown-{{ $flowMeterInspectionReport->id }}" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <svg class="icon-bs icon-20"><use href="{{ asset('svg/bootstrap-icons.svg') }}#three-dots-vertical"></use></svg>
        </button>

        <div class="dropdown-menu dropdown-menu-end" aria-labelledby="flowMeterInspectionReportOverviewDropdown-{{ $flowMeterInspectionReport->id }}">
            @unless($flowMeterInspectionReport->isFinished())
                @can('approve', $flowMeterInspectionReport)
                    <a class="dropdown-item dropdown-item-success d-inline-flex align-items-center" href="{{ route('flow-meter-inspection-reports.finish', ['flow_meter_inspection_report' => $flowMeterInspectionReport, 'redirect' => $actionRedirect ?? 'index']) }}">
                        <svg class="icon-bs icon-16 me-2"><use href="{{ asset('svg/bootstrap-icons.svg') }}#check2-square"></use></svg>
                        Erledigen
                    </a>
                @endcan
            @endunless
            @can('update', $flowMeterInspectionReport)
                <a class="dropdown-item d-inline-flex align-items-center" href="{{ route('flow-meter-inspection-reports.edit', $flowMeterInspectionReport) }}">
                    <svg class="icon-bs icon-16 me-2"><use href="{{ asset('svg/bootstrap-icons.svg') }}#pencil"></use></svg>
                    Bearbeiten
                </a>
            @endcan
            @can('email', $flowMeterInspectionReport)
                <a class="dropdown-item d-inline-flex align-items-center" href="{{ route('flow-meter-inspection-reports.email', ['flow_meter_inspection_report' => $flowMeterInspectionReport, 'redirect' => $actionRedirect ?? 'index']) }}">
                    <svg class="icon-bs icon-16 me-2"><use href="{{ asset('svg/bootstrap-icons.svg') }}#envelope"></use></svg>
                    Email senden
                </a>
            @endcan
            @can('createPdf', $flowMeterInspectionReport)
                <a class="dropdown-item d-inline-flex align-items-center" href="{{ route('flow-meter-inspection-reports.download', $flowMeterInspectionReport) }}" target="_blank">
                    <svg class="icon-bs icon-16 me-2"><use href="{{ asset('svg/bootstrap-icons.svg') }}#printer"></use></svg>
                    PDF erstellen
                </a>
            @endcan
            <a class="dropdown-item d-inline-flex align-items-center" href="#">
                <svg class="icon-bs icon-16 me-2"><use href="{{ asset('svg/bootstrap-icons.svg') }}#star"></use></svg>
                Favorisieren
            </a>
            @if(auth()->user()->can('sign', $flowMeterInspectionReport) || auth()->user()->can('emailSignatureRequest', $flowMeterInspectionReport) || auth()->user()->can('emailDownloadRequest', $flowMeterInspectionReport))
                <div class="dropdown-divider"></div>
            @endif
            @can('sign', $flowMeterInspectionReport)
                <a class="dropdown-item d-inline-flex align-items-center" href="{{ route('flow-meter-inspection-reports.sign', ['flow_meter_inspection_report' => $flowMeterInspectionReport, 'redirect' => $actionRedirect ?? 'index']) }}">
                    <svg class="icon-bs icon-16 me-2"><use href="{{ asset('svg/bootstrap-icons.svg') }}#pen"></use></svg>
                    Unterschreiben lassen
                </a>
            @endcan
            @can('emailSignatureRequest', $flowMeterInspectionReport)
                <a class="dropdown-item d-inline-flex align-items-center" href="{{ route('flow-meter-inspection-reports.email-signature-request', ['flow_meter_inspection_report' => $flowMeterInspectionReport, 'redirect' => $actionRedirect ?? 'index']) }}">
                    <svg class="icon-bs icon-16 me-2"><use href="{{ asset('svg/bootstrap-icons.svg') }}#envelope"></use></svg>
                    Unterschrift Anfrage senden
                </a>
            @endcan
            @can('emailDownloadRequest', $flowMeterInspectionReport)
                <a class="dropdown-item d-inline-flex align-items-center" href="{{ route('flow-meter-inspection-reports.email-download-request', ['flow_meter_inspection_report' => $flowMeterInspectionReport, 'redirect' => $actionRedirect ?? 'index']) }}">
                    <svg class="icon-bs icon-16 me-2"><use href="{{ asset('svg/bootstrap-icons.svg') }}#download"></use></svg>
                    Download Link senden
                </a>
            @endcan
            @if(auth()->user()->can('delete', $flowMeterInspectionReport) && (auth()->user()->can('sign', $flowMeterInspectionReport) || auth()->user()->can('emailSignatureRequest', $flowMeterInspectionReport) || auth()->user()->can('emailDownloadRequest', $flowMeterInspectionReport)))
                <div class="dropdown-divider"></div>
            @endif
            @can('delete', $flowMeterInspectionReport)
                <form action="{{ route('flow-meter-inspection-reports.destroy', ['flow_meter_inspection_report' => $flowMeterInspectionReport, 'redirect' => $actionRedirect ?? 'index']) }}" method="post">
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="dropdown-item dropdown-item-danger d-inline-flex align-items-center">
                        <svg class="icon-bs icon-16 me-2"><use href="{{ asset('svg/bootstrap-icons.svg') }}#trash"></use></svg>
                        Entfernen
                    </button>
                </form>
            @endcan
        </div>
    </div>

    <svg class="icon-bs icon-16 q-row__chevron d-md-none"><use href="{{ asset('svg/bootstrap-icons.svg') }}#chevron-right"></use></svg>
</div>
