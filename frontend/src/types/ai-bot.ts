export type LlmBot = {
  id: number
  name: string
  type: 'llm'
  model: string
  prompt: string
  temperature: number
  enabled: boolean
}

export type WorkflowBot = {
  id: number
  name: string
  type: 'workflow'
  workflow: string
  enabled: boolean
}

export type AiBot =
  | LlmBot
  | WorkflowBot