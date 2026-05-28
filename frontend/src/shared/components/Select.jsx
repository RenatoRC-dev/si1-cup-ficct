export default function Select({
  label,
  error,
  options = [],
  className = '',
  id,
  placeholder = 'Seleccione una opcion',
  ...props
}) {
  const inputId = id || props.name

  return (
    <label className={`field ${className}`.trim()} htmlFor={inputId}>
      {label && <span className="field__label">{label}</span>}
      <select id={inputId} className="field__control" {...props}>
        <option value="">{placeholder}</option>
        {options.map((option) => (
          <option key={option.value} value={option.value}>
            {option.label}
          </option>
        ))}
      </select>
      {error && <span className="field__error">{error}</span>}
    </label>
  )
}
