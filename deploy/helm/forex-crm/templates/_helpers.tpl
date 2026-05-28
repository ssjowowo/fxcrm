{{/* Common labels */}}
{{- define "forex-crm.labels" -}}
app.kubernetes.io/name: forex-crm
app.kubernetes.io/instance: {{ .Release.Name }}
app.kubernetes.io/version: {{ .Chart.AppVersion | quote }}
app.kubernetes.io/managed-by: {{ .Release.Service }}
helm.sh/chart: {{ printf "%s-%s" .Chart.Name .Chart.Version | replace "+" "_" }}
{{- end }}

{{/* Selector labels for a given role */}}
{{- define "forex-crm.selectorLabels" -}}
app.kubernetes.io/name: forex-crm
app.kubernetes.io/instance: {{ .Release.Name }}
app.kubernetes.io/role: {{ .role }}
{{- end }}
