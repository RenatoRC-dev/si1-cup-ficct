import Button from '../../../../shared/components/Button'

export default function ExportButtons({ onExport, loading = false, disabled = false }) {
  return (
    <div className="page-actions">
      <Button variant="secondary" disabled={disabled || loading} onClick={() => onExport('html')}>
        HTML
      </Button>
      <Button variant="secondary" disabled={disabled || loading} onClick={() => onExport('xls')}>
        Excel
      </Button>
      <Button variant="secondary" disabled={disabled || loading} onClick={() => onExport('pdf')}>
        PDF
      </Button>
    </div>
  )
}
